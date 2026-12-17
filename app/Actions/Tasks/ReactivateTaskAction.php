<?php

declare(strict_types=1);

namespace App\Actions\Tasks;

use App\Enums\TaskStatus;
use App\Models\Task;
use App\Models\User;
use App\Services\TaskAlarmService;
use Illuminate\Support\Carbon;

readonly class ReactivateTaskAction
{
    public function execute(
        Task $task,
        ?User $actor = null,
        ?int $allocatedMinutes = null,
        ?Carbon $dueAt = null,
        TaskStatus $targetStatus = TaskStatus::InProgress,
    ): Task {
        $now = Carbon::now();
        $minutes = $allocatedMinutes ?? $task->allocated_minutes;

        $resolvedDueAt = $dueAt;
        if ($resolvedDueAt !== null && $resolvedDueAt->lessThanOrEqualTo($now)) {
            $resolvedDueAt = null;
        }

        if ($resolvedDueAt === null && $minutes !== null && $minutes > 0 && $targetStatus === TaskStatus::InProgress) {
            $resolvedDueAt = $now->copy()->addMinutes($minutes);
        }

        $updates = [
            'status' => $targetStatus,
            'allocated_minutes' => $minutes,
            'started_at' => $targetStatus === TaskStatus::InProgress ? $now : null,
            'due_at' => $resolvedDueAt,
            'completed_by' => null,
            'completed_at' => null,
            'closed_incomplete_at' => null,
        ];

        $task->update($updates);
        $freshTask = $task->refresh();

        if (app()->bound(TaskAlarmService::class)) {
            app(TaskAlarmService::class)->notifyStatusChange($freshTask, $targetStatus, $actor);
        } else {
            app()->make(TaskAlarmService::class)->notifyStatusChange($freshTask, $targetStatus, $actor);
        }

        return $freshTask;
    }
}
