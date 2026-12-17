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

        $isWindowExpired = $this->isWindowExpired($task, $now);

        match ($newStatus) {
            TaskStatus::Pending => $updates += $this->pendingUpdates($task, $now, $isWindowExpired),
            TaskStatus::InProgress => $updates += $this->inProgressUpdates($task, $now, $previousStatus, $isWindowExpired),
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

    private function isWindowExpired(Task $task, Carbon $now): bool
    {
        if ($task->due_at !== null && $task->due_at->lessThanOrEqualTo($now)) {
            return true;
        }

        if ($task->started_at !== null && $task->allocated_minutes !== null && $task->allocated_minutes > 0) {
            return $task->started_at->copy()->addMinutes($task->allocated_minutes)->lessThanOrEqualTo($now);
        }

        return false;
    }

    /**
     * @return array<string, mixed>
     */
    private function pendingUpdates(Task $task, Carbon $now, bool $isWindowExpired): array
    {
        $updates = [
            'completed_by' => null,
            'completed_at' => null,
            'closed_incomplete_at' => null,
        ];

        // Si el inicio ya pasó o la ventana ya venció, limpiamos las fechas vencidas
        // para que syncScheduledStatuses() no vuelva a mover la tarea automáticamente.
        if ($task->started_at !== null && $task->started_at->lessThanOrEqualTo($now)) {
            $updates['started_at'] = null;
        }

        if ($isWindowExpired || ($task->due_at !== null && $task->due_at->lessThanOrEqualTo($now))) {
            $updates['due_at'] = null;
            $updates['started_at'] = null;
        }

        return $updates;
    }

    /**
     * @return array<string, mixed>
     */
    private function inProgressUpdates(
        Task $task,
        Carbon $now,
        TaskStatus $previousStatus,
        bool $isWindowExpired,
    ): array {
        $updates = [
            'started_at' => $task->started_at ?? $now,
            'completed_by' => null,
            'completed_at' => null,
            'closed_incomplete_at' => null,
        ];

        // Al reactivar desde "No completada" con ventana vencida (o si el tiempo ya venció),
        // reiniciamos el conteo desde ahora para evitar que vuelva a expirar de inmediato,
        // respetando fechas futuras que el usuario haya personalizado explícitamente.
        $hasFutureDue = $task->due_at !== null && $task->due_at->greaterThan($now);
        if ($isWindowExpired || ($previousStatus === TaskStatus::Incomplete && ! $hasFutureDue)) {
            $updates['started_at'] = $now;

            if ($task->due_at !== null && $task->due_at->lessThanOrEqualTo($now)) {
                $updates['due_at'] = $task->allocated_minutes !== null && $task->allocated_minutes > 0
                    ? $now->copy()->addMinutes($task->allocated_minutes)
                    : null;
            }
        }

        return $updates;
    }
}
