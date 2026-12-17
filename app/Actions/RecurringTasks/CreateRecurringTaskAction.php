<?php

declare(strict_types=1);

namespace App\Actions\RecurringTasks;

use App\Enums\RecurrenceFrequency;
use App\Enums\TaskPriority;
use App\Models\RecurringTask;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

readonly class CreateRecurringTaskAction
{
    /**
     * @param  array<string, mixed>  $data
     * @param  list<int>  $assigneeIds
     */
    public function execute(array $data, array $assigneeIds, User $actor): RecurringTask
    {
        return DB::transaction(function () use ($data, $assigneeIds, $actor): RecurringTask {
            $frequency = RecurrenceFrequency::from((string) $data['frequency']);
            $daysOfWeek = $frequency === RecurrenceFrequency::Weekly
                ? array_values(array_unique(array_map('intval', (array) ($data['days_of_week'] ?? []))))
                : null;

            $dayOfMonth = $frequency === RecurrenceFrequency::Monthly && ! empty($data['day_of_month'])
                ? (int) $data['day_of_month']
                : null;

            $recurringTask = RecurringTask::query()->create([
                'created_by' => $actor->id,
                'work_group_id' => ! empty($data['work_group_id']) ? (int) $data['work_group_id'] : null,
                'title' => (string) $data['title'],
                'description' => isset($data['description']) && $data['description'] !== '' ? (string) $data['description'] : null,
                'priority' => TaskPriority::from((string) $data['priority']),
                'frequency' => $frequency,
                'interval_every' => max(1, (int) ($data['interval_every'] ?? 1)),
                'days_of_week' => $daysOfWeek,
                'day_of_month' => $dayOfMonth,
                'start_date' => Carbon::parse((string) $data['start_date'])->toDateString(),
                'end_date' => ! empty($data['end_date']) ? Carbon::parse((string) $data['end_date'])->toDateString() : null,
                'scheduled_time' => Carbon::createFromFormat('H:i', (string) $data['scheduled_time'])->format('H:i:s'),
                'allocated_minutes' => ! empty($data['allocated_minutes']) ? (int) $data['allocated_minutes'] : null,
                'color' => ! empty($data['color']) ? (string) $data['color'] : '#4f46e5',
                'is_active' => (bool) ($data['is_active'] ?? true),
            ]);

            if ($assigneeIds === [] && $recurringTask->work_group_id === null) {
                $assigneeIds = [$actor->id];
            }

            $recurringTask->assignees()->sync($assigneeIds);

            app(\App\Services\RecurringTaskCalendarService::class)->generateDueInstances(null, $recurringTask);

            return $recurringTask;
        });
    }
}
