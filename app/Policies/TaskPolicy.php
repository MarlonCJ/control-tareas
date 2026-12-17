<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\ModuleKey;
use App\Enums\WorkGroupRole;
use App\Models\Task;
use App\Models\User;

class TaskPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasModule(ModuleKey::Tasks);
    }

    public function view(User $user, Task $task): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if (! $user->hasModule(ModuleKey::Tasks)) {
            return false;
        }

        if ($task->created_by === $user->id) {
            return true;
        }

        if ($task->assignees()->where('users.id', $user->id)->exists()) {
            return true;
        }

        if ($task->work_group_id !== null) {
            return $task->workGroup()
                ->whereHas('members', fn ($q) => $q->where('users.id', $user->id))
                ->exists();
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->hasModule(ModuleKey::Tasks);
    }

    public function update(User $user, Task $task): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if (! $user->hasModule(ModuleKey::Tasks)) {
            return false;
        }

        if ($task->created_by === $user->id) {
            return true;
        }

        if ($task->work_group_id !== null) {
            return $task->workGroup()
                ->whereHas('members', function ($q) use ($user): void {
                    $q->where('users.id', $user->id)
                        ->where('work_group_user.role', WorkGroupRole::Leader->value);
                })
                ->exists();
        }

        return false;
    }

    public function updateStatus(User $user, Task $task): bool
    {
        return $this->view($user, $task);
    }

    public function delete(User $user, Task $task): bool
    {
        return $this->update($user, $task);
    }
}
