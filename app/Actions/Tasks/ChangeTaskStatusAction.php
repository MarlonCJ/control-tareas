<?php

declare(strict_types=1);

namespace App\Actions\Tasks;

use App\Enums\TaskStatus;
use App\Models\Task;
use App\Models\User;
use App\Services\TaskAlarmService;
use Illuminate\Support\Carbon;

readonly class ChangeTaskStatusAction
{
    public function execute(Task $task, TaskStatus $newStatus, ?User $actor = null): Task
    {
        $previousStatus = $task->status;
        $now = Carbon::now();

        $updates = [
            'status' => $newStatus,
        ];

        match ($newStatus) {
            TaskStatus::Pending => $updates += [
                'completed_by' => null,
                'completed_at' => null,
                'closed_incomplete_at' => null,
            ],
            TaskStatus::InProgress => $updates += [
                'started_at' => $task->started_at ?? $now,
                'completed_by' => null,
                'completed_at' => null,
                'closed_incomplete_at' => null,
            ],
            TaskStatus::Completed => $updates += [
                'completed_by' => $actor?->id,
                'completed_at' => $now,
                'closed_incomplete_at' => null,
            ],
            TaskStatus::Incomplete => $updates += [
                'completed_by' => null,
                'completed_at' => null,
                'closed_incomplete_at' => $now,
            ],
        };

        $task->update($updates);
        $freshTask = $task->refresh();

        if ($previousStatus !== $newStatus && app()->bound(TaskAlarmService::class)) {
            app(TaskAlarmService::class)->notifyStatusChange($freshTask, $newStatus, $actor);
        } elseif ($previousStatus !== $newStatus) {
            app()->make(TaskAlarmService::class)->notifyStatusChange($freshTask, $newStatus, $actor);
        }

        return $freshTask;
    }
}
