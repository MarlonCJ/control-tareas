<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\StudySchedule;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Carbon;

readonly class TimelineService
{
    private const int DAY_START_HOUR = 6;

    private const int DAY_END_HOUR = 23;

    public function __construct(
        private TaskQueryService $taskQueryService,
        private TaskTrafficLightService $trafficLightService,
    ) {}

    /**
     * @return array{
     *     mode: string,
     *     reference_date: Carbon,
     *     days: list<array{
     *         date: Carbon,
     *         blocks: list<array<string, mixed>>,
     *         free_slots: list<array{start: string, end: string, minutes: int}>,
     *         busy_minutes: int,
     *         free_minutes: int,
     *         occupancy_percent: int
     *     }>,
     *     total_busy_minutes: int,
     *     total_free_minutes: int
     * }
     */
    public function buildFor(User $user, string $mode, Carbon $referenceDate): array
    {
        $mode = $mode === 'week' ? 'week' : 'day';

        $dates = [];
        if ($mode === 'week') {
            $startOfWeek = $referenceDate->copy()->startOfWeek(Carbon::MONDAY);
            for ($i = 0; $i < 7; $i++) {
                $dates[] = $startOfWeek->copy()->addDays($i);
            }
        } else {
            $dates[] = $referenceDate->copy()->startOfDay();
        }

        $rangeStart = $dates[0]->copy()->startOfDay();
        $rangeEnd = $dates[count($dates) - 1]->copy()->endOfDay();

        $schedules = StudySchedule::query()
            ->with('tasks')
            ->where('user_id', $user->id)
            ->where(function ($query) use ($rangeStart, $rangeEnd): void {
                $query->where(function ($dateQuery) use ($rangeStart, $rangeEnd): void {
                    $dateQuery->whereDate('study_date', '>=', $rangeStart->toDateString())
                        ->whereDate('study_date', '<=', $rangeEnd->toDateString());
                })->orWhere('is_recurring', true);
            })
            ->orderBy('start_time')
            ->get();

        $tasks = $this->taskQueryService
            ->visibleTo($user)
            ->where(function ($query) use ($rangeStart, $rangeEnd): void {
                $query->whereBetween('started_at', [$rangeStart, $rangeEnd])
                    ->orWhereBetween('due_at', [$rangeStart, $rangeEnd]);
            })
            ->get();

        $daysData = [];
        $totalBusy = 0;
        $totalFree = 0;

        foreach ($dates as $day) {
            $dayResult = $this->buildDay($day, $schedules, $tasks);
            $daysData[] = $dayResult;
            $totalBusy += $dayResult['busy_minutes'];
            $totalFree += $dayResult['free_minutes'];
        }

        return [
            'mode' => $mode,
            'reference_date' => $referenceDate,
            'days' => $daysData,
            'total_busy_minutes' => $totalBusy,
            'total_free_minutes' => $totalFree,
        ];
    }

    /**
     * @param  \Illuminate\Database\Eloquent\Collection<int, StudySchedule>  $schedules
     * @param  \Illuminate\Database\Eloquent\Collection<int, Task>  $tasks
     * @return array{
     *     date: Carbon,
     *     blocks: list<array<string, mixed>>,
     *     free_slots: list<array{start: string, end: string, minutes: int}>,
     *     busy_minutes: int,
     *     free_minutes: int,
     *     occupancy_percent: int
     * }
     */
    private function buildDay(Carbon $day, $schedules, $tasks): array
    {
        $dayStart = $day->copy()->setTime(self::DAY_START_HOUR, 0, 0);
        $dayEnd = $day->copy()->setTime(self::DAY_END_HOUR, 0, 0);
        $dayTotalMinutes = (int) $dayStart->diffInMinutes($dayEnd);

        $blocks = [];
        /** @var list<array{0: int, 1: int}> $busyIntervals */
        $busyIntervals = [];

        foreach ($schedules as $schedule) {
            $matchesDate = $schedule->study_date !== null && $schedule->study_date->isSameDay($day);
            $matchesRecurring = $schedule->is_recurring && $schedule->day_of_week === $day->dayOfWeekIso;

            if (! $matchesDate && ! $matchesRecurring) {
                continue;
            }

            $start = Carbon::parse($day->toDateString().' '.$schedule->start_time);
            $end = Carbon::parse($day->toDateString().' '.$schedule->end_time);
            if ($end->lessThanOrEqualTo($start)) {
                continue;
            }

            $blocks[] = [
                'type' => 'study',
                'id' => $schedule->id,
                'title' => $schedule->subject,
                'subtitle' => $schedule->topic,
                'start' => $start->format('H:i'),
                'end' => $end->format('H:i'),
                'start_ts' => $start->timestamp,
                'duration_minutes' => (int) $start->diffInMinutes($end),
                'color' => $schedule->color,
                'linked_tasks' => $schedule->tasks,
                'traffic' => null,
                'task' => null,
            ];

            $clampedStart = max($start->timestamp, $dayStart->timestamp);
            $clampedEnd = min($end->timestamp, $dayEnd->timestamp);
            if ($clampedEnd > $clampedStart) {
                $busyIntervals[] = [$clampedStart, $clampedEnd];
            }
        }

        foreach ($tasks as $task) {
            [$start, $end] = $this->trafficLightService->resolveWindow($task);
            if ($start === null || $end === null) {
                if ($task->due_at !== null && $task->due_at->isSameDay($day)) {
                    $end = $task->due_at->copy();
                    $start = $end->copy()->subMinutes(max(30, $task->allocated_minutes ?? 30));
                } elseif ($task->started_at !== null && $task->started_at->isSameDay($day)) {
                    $start = $task->started_at->copy();
                    $end = $start->copy()->addMinutes(max(30, $task->allocated_minutes ?? 30));
                } else {
                    continue;
                }
            }

            if ($end->lessThan($day->copy()->startOfDay()) || $start->greaterThan($day->copy()->endOfDay())) {
                continue;
            }

            $displayStart = $start->lessThan($day->copy()->startOfDay()) ? $day->copy()->startOfDay() : $start;
            $displayEnd = $end->greaterThan($day->copy()->endOfDay()) ? $day->copy()->endOfDay() : $end;

            $blocks[] = [
                'type' => 'task',
                'id' => $task->id,
                'title' => $task->title,
                'subtitle' => $task->workGroup ? 'Grupo: '.$task->workGroup->name : 'Tarea individual',
                'start' => $displayStart->format('H:i'),
                'end' => $displayEnd->format('H:i'),
                'start_ts' => $displayStart->timestamp,
                'duration_minutes' => max(1, (int) $displayStart->diffInMinutes($displayEnd)),
                'color' => null,
                'linked_tasks' => collect(),
                'traffic' => $this->trafficLightService->evaluate($task),
                'task' => $task,
            ];

            $clampedStart = max($displayStart->timestamp, $dayStart->timestamp);
            $clampedEnd = min($displayEnd->timestamp, $dayEnd->timestamp);
            if ($clampedEnd > $clampedStart) {
                $busyIntervals[] = [$clampedStart, $clampedEnd];
            }
        }

        usort($blocks, fn (array $a, array $b): int => $a['start_ts'] <=> $b['start_ts']);

        $merged = $this->mergeIntervals($busyIntervals);

        $busyMinutes = 0;
        foreach ($merged as [$s, $e]) {
            $busyMinutes += (int) round(($e - $s) / 60);
        }

        $freeSlots = [];
        $cursor = $dayStart->timestamp;

        foreach ($merged as [$s, $e]) {
            if ($s > $cursor) {
                $mins = (int) round(($s - $cursor) / 60);
                if ($mins >= 15) {
                    $freeSlots[] = [
                        'start' => Carbon::createFromTimestamp($cursor)->format('H:i'),
                        'end' => Carbon::createFromTimestamp($s)->format('H:i'),
                        'minutes' => $mins,
                    ];
                }
            }
            $cursor = max($cursor, $e);
        }

        if ($cursor < $dayEnd->timestamp) {
            $mins = (int) round(($dayEnd->timestamp - $cursor) / 60);
            if ($mins >= 15) {
                $freeSlots[] = [
                    'start' => Carbon::createFromTimestamp($cursor)->format('H:i'),
                    'end' => Carbon::createFromTimestamp($dayEnd->timestamp)->format('H:i'),
                    'minutes' => $mins,
                ];
            }
        }

        $freeMinutes = max(0, $dayTotalMinutes - $busyMinutes);
        $occupancyPercent = $dayTotalMinutes > 0
            ? (int) min(100, round(($busyMinutes / $dayTotalMinutes) * 100))
            : 0;

        return [
            'date' => $day,
            'blocks' => $blocks,
            'free_slots' => $freeSlots,
            'busy_minutes' => $busyMinutes,
            'free_minutes' => $freeMinutes,
            'occupancy_percent' => $occupancyPercent,
        ];
    }

    /**
     * @param  list<array{0: int, 1: int}>  $intervals
     * @return list<array{0: int, 1: int}>
     */
    private function mergeIntervals(array $intervals): array
    {
        if ($intervals === []) {
            return [];
        }

        usort($intervals, fn (array $a, array $b): int => $a[0] <=> $b[0]);

        $merged = [$intervals[0]];
        for ($i = 1, $count = count($intervals); $i < $count; $i++) {
            $lastIndex = count($merged) - 1;
            if ($intervals[$i][0] <= $merged[$lastIndex][1]) {
                $merged[$lastIndex][1] = max($merged[$lastIndex][1], $intervals[$i][1]);
            } else {
                $merged[] = $intervals[$i];
            }
        }

        return $merged;
    }
}
