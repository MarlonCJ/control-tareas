<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\ModuleKey;
use App\Models\RecurringTask;
use App\Models\User;

class RecurringTaskPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasModule(ModuleKey::RecurringTasks);
    }

    public function view(User $user, RecurringTask $recurringTask): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if (! $user->hasModule(ModuleKey::RecurringTasks)) {
            return false;
        }

        if ($recurringTask->created_by === $user->id) {
            return true;
        }

        if ($recurringTask->assignees()->where('users.id', $user->id)->exists()) {
            return true;
        }

        if ($recurringTask->work_group_id !== null) {
            return $recurringTask->workGroup()
                ->whereHas('members', fn ($q) => $q->where('users.id', $user->id))
                ->exists();
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->hasModule(ModuleKey::RecurringTasks);
    }

    public function update(User $user, RecurringTask $recurringTask): bool
    {
        return $this->view($user, $recurringTask);
    }

    public function delete(User $user, RecurringTask $recurringTask): bool
    {
        return $user->isAdmin();
    }
}
