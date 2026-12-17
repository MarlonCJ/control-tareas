<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\RecurrenceFrequency;
use App\Enums\TaskStatus;
use App\Models\RecurringTask;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

readonly class RecurringTaskCalendarService
{
    /**
     * @return Builder<RecurringTask>
     */
    public function visibleTo(User $user): Builder
    {
        $query = RecurringTask::query()->with(['workGroup', 'creator', 'assignees']);

        if ($user->isAdmin()) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($user): void {
            $q->where('created_by', $user->id)
                ->orWhereHas('assignees', fn (Builder $sub) => $sub->where('users.id', $user->id))
                ->orWhereHas('workGroup.members', fn (Builder $sub) => $sub->where('users.id', $user->id));
        });
    }

    public function occursOn(RecurringTask $recurringTask, Carbon $date): bool
    {
        if (! $recurringTask->is_active) {
            return false;
        }

        $target = $date->copy()->startOfDay();
        $start = $recurringTask->start_date->copy()->startOfDay();

        if ($target->lessThan($start)) {
            return false;
        }

        if ($recurringTask->end_date !== null && $target->greaterThan($recurringTask->end_date->copy()->startOfDay())) {
            return false;
        }

        $interval = max(1, (int) $recurringTask->interval_every);

        return match ($recurringTask->frequency) {
            RecurrenceFrequency::Daily => ((int) $start->diffInDays($target)) % $interval === 0,
            RecurrenceFrequency::Weekly => $this->matchesWeekly($start, $target, $interval, (array) ($recurringTask->days_of_week ?? [])),
            RecurrenceFrequency::Monthly => $this->matchesMonthly($start, $target, $interval, (int) ($recurringTask->day_of_month ?: $start->day)),
        };
    }

    /**
     * @param  Collection<int, RecurringTask>  $recurringTasks
     * @return array{
     *     month: Carbon,
     *     weeks: list<list<array{
     *         date: Carbon,
     *         in_month: bool,
     *         is_today: bool,
     *         events: list<array{task: RecurringTask, time: string}>
     *     }>>
     * }
     */
    public function buildMonthlyGrid(Collection $recurringTasks, Carbon $month): array
    {
        $firstOfMonth = $month->copy()->startOfMonth();
        $lastOfMonth = $month->copy()->endOfMonth();

        $gridStart = $firstOfMonth->copy()->startOfWeek(Carbon::MONDAY);
        $gridEnd = $lastOfMonth->copy()->endOfWeek(Carbon::SUNDAY);

        $today = Carbon::today();
        $weeks = [];
        $cursor = $gridStart->copy();

        while ($cursor->lessThanOrEqualTo($gridEnd)) {
            $week = [];
            for ($i = 0; $i < 7; $i++) {
                $day = $cursor->copy();
                $events = [];

                foreach ($recurringTasks as $rt) {
                    if ($this->occursOn($rt, $day)) {
                        $events[] = [
                            'task' => $rt,
                            'time' => substr((string) $rt->scheduled_time, 0, 5),
                        ];
                    }
                }

                usort($events, fn (array $a, array $b): int => strcmp($a['time'], $b['time']));

                $week[] = [
                    'date' => $day,
                    'in_month' => $day->month === $firstOfMonth->month,
                    'is_today' => $day->isSameDay($today),
                    'events' => $events,
                ];

                $cursor->addDay();
            }
            $weeks[] = $week;
        }

        return [
            'month' => $firstOfMonth,
            'weeks' => $weeks,
        ];
    }

    public function generateDueInstances(?Carbon $date = null, ?RecurringTask $only = null): int
    {
        $targetDate = ($date ?? Carbon::today())->copy()->startOfDay();
        $createdCount = 0;

        $candidates = $only !== null
            ? collect([$only->loadMissing('assignees')])
            : RecurringTask::query()->with('assignees')->where('is_active', true)->get();

        foreach ($candidates as $recurringTask) {
            if (! $this->occursOn($recurringTask, $targetDate)) {
                continue;
            }

            if ($recurringTask->last_generated_for_date !== null && $recurringTask->last_generated_for_date->isSameDay($targetDate)) {
                continue;
            }

            DB::transaction(function () use ($recurringTask, $targetDate, &$createdCount): void {
                $startedAt = Carbon::parse($targetDate->toDateString().' '.$recurringTask->scheduled_time);
                $dueAt = $recurringTask->allocated_minutes !== null && $recurringTask->allocated_minutes > 0
                    ? $startedAt->copy()->addMinutes($recurringTask->allocated_minutes)
                    : $startedAt->copy()->addHour();

                $task = Task::query()->create([
                    'work_group_id' => $recurringTask->work_group_id,
                    'recurring_task_id' => $recurringTask->id,
                    'created_by' => $recurringTask->created_by,
                    'title' => $recurringTask->title,
                    'description' => $recurringTask->description,
                    'status' => TaskStatus::Pending,
                    'priority' => $recurringTask->priority,
                    'allocated_minutes' => $recurringTask->allocated_minutes,
                    'started_at' => $startedAt,
                    'due_at' => $dueAt,
                ]);

                $now = Carbon::now();
                $syncPayload = [];
                foreach ($recurringTask->assignees as $assignee) {
                    $syncPayload[$assignee->id] = [
                        'assigned_by' => $recurringTask->created_by,
                        'assigned_at' => $now,
                    ];
                }
                if ($syncPayload !== []) {
                    $task->assignees()->sync($syncPayload);
                }

                $recurringTask->update([
                    'last_generated_for_date' => $targetDate->toDateString(),
                ]);

                app(TaskAlarmService::class)->notifyRecurringTaskCreated($task);

                $createdCount++;
            });
        }

        return $createdCount;
    }

    /**
     * @param  array<int, int|string>  $daysOfWeek
     */
    private function matchesWeekly(Carbon $start, Carbon $target, int $interval, array $daysOfWeek): bool
    {
        $allowedDays = array_map('intval', $daysOfWeek);
        if (! in_array($target->dayOfWeekIso, $allowedDays, true)) {
            return false;
        }

        $startWeek = $start->copy()->startOfWeek(Carbon::MONDAY);
        $targetWeek = $target->copy()->startOfWeek(Carbon::MONDAY);
        $weeksDiff = (int) $startWeek->diffInWeeks($targetWeek);

        return $weeksDiff % $interval === 0;
    }

    private function matchesMonthly(Carbon $start, Carbon $target, int $interval, int $desiredDay): bool
    {
        $monthsDiff = (($target->year - $start->year) * 12) + ($target->month - $start->month);
        if ($monthsDiff < 0 || $monthsDiff % $interval !== 0) {
            return false;
        }

        $effectiveDay = min($desiredDay, $target->daysInMonth);

        return $target->day === $effectiveDay;
    }
}
