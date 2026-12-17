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

readonly class CreateTaskAction
{
    /**
     * @param  array<string, mixed>  $data
     * @param  list<int>  $assigneeIds
     *
     * @throws ValidationException
     */
    public function execute(array $data, array $assigneeIds, User $actor): Task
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

        return DB::transaction(function () use ($data, $workGroupId, $assigneeIds, $actor): Task {
            $status = TaskStatus::from((string) $data['status']);
            $priority = TaskPriority::from((string) $data['priority']);
            $now = Carbon::now();

            $startedAt = ! empty($data['started_at']) ? Carbon::parse((string) $data['started_at']) : null;
            if ($status === TaskStatus::InProgress && $startedAt === null) {
                $startedAt = $now;
            }

            $task = Task::query()->create([
                'work_group_id' => $workGroupId,
                'created_by' => $actor->id,
                'completed_by' => $status === TaskStatus::Completed ? $actor->id : null,
                'title' => (string) $data['title'],
                'description' => isset($data['description']) && $data['description'] !== '' ? (string) $data['description'] : null,
                'status' => $status,
                'priority' => $priority,
                'allocated_minutes' => ! empty($data['allocated_minutes']) ? (int) $data['allocated_minutes'] : null,
                'started_at' => $startedAt,
                'due_at' => ! empty($data['due_at']) ? Carbon::parse((string) $data['due_at']) : null,
                'completed_at' => $status === TaskStatus::Completed ? $now : null,
                'closed_incomplete_at' => $status === TaskStatus::Incomplete ? $now : null,
            ]);

            if ($assigneeIds === [] && $workGroupId === null) {
                $assigneeIds = [$actor->id];
            }

            $syncPayload = [];
            foreach ($assigneeIds as $userId) {
                $syncPayload[$userId] = [
                    'assigned_by' => $actor->id,
                    'assigned_at' => $now,
                ];
            }

            $task->assignees()->sync($syncPayload);

            return $task;
        });
    }
}
