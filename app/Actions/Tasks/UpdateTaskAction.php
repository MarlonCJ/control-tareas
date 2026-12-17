<?php

declare(strict_types=1);

namespace App\Actions\Tasks;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Task;
use App\Models\User;
use App\Models\WorkGroup;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

readonly class UpdateTaskAction
{
    public function __construct(
        private ChangeTaskStatusAction $changeTaskStatusAction,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @param  list<int>  $assigneeIds
     *
     * @throws ValidationException
     */
    public function execute(Task $task, array $data, array $assigneeIds, User $actor): Task
    {
        $workGroupId = ! empty($data['work_group_id']) ? (int) $data['work_group_id'] : null;

        if ($workGroupId !== null && ! $actor->isAdmin()) {
            $isMember = WorkGroup::query()
                ->where('id', $workGroupId)
                ->where(function ($query) use ($actor): void {
                    $query->where('created_by', $actor->id)
                        ->orWhereHas('members', fn ($q) => $q->where('users.id', $actor->id));
                })
                ->exists();

            if (! $isMember) {
                throw ValidationException::withMessages([
                    'work_group_id' => 'No perteneces al grupo de trabajo seleccionado.',
                ]);
            }
        }

        return DB::transaction(function () use ($task, $data, $workGroupId, $assigneeIds, $actor): Task {
            $newStatus = TaskStatus::from((string) $data['status']);
            $statusChanged = $task->status !== $newStatus;

            $task->update([
                'work_group_id' => $workGroupId,
                'title' => (string) $data['title'],
                'description' => isset($data['description']) && $data['description'] !== '' ? (string) $data['description'] : null,
                'priority' => TaskPriority::from((string) $data['priority']),
                'allocated_minutes' => ! empty($data['allocated_minutes']) ? (int) $data['allocated_minutes'] : null,
                'started_at' => ! empty($data['started_at']) ? Carbon::parse((string) $data['started_at']) : null,
                'due_at' => ! empty($data['due_at']) ? Carbon::parse((string) $data['due_at']) : null,
            ]);

            if ($statusChanged) {
                $this->changeTaskStatusAction->execute($task, $newStatus, $actor);
            }

            $now = Carbon::now();
            $existingAssignedAt = $task->assignees()
                ->pluck('task_user.assigned_at', 'users.id')
                ->all();

            $syncPayload = [];
            foreach ($assigneeIds as $userId) {
                $syncPayload[$userId] = [
                    'assigned_by' => $actor->id,
                    'assigned_at' => $existingAssignedAt[$userId] ?? $now,
                ];
            }

            $task->assignees()->sync($syncPayload);

            return $task->refresh();
        });
    }
}
