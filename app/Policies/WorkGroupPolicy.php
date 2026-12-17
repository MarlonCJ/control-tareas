<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\ModuleKey;
use App\Enums\WorkGroupRole;
use App\Models\User;
use App\Models\WorkGroup;

class WorkGroupPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasModule(ModuleKey::WorkGroups);
    }

    public function view(User $user, WorkGroup $workGroup): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if (! $user->hasModule(ModuleKey::WorkGroups)) {
            return false;
        }

        return $workGroup->created_by === $user->id
            || $workGroup->members()->where('users.id', $user->id)->exists();
    }

    public function create(User $user): bool
    {
        return $user->hasModule(ModuleKey::WorkGroups);
    }

    public function update(User $user, WorkGroup $workGroup): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if (! $user->hasModule(ModuleKey::WorkGroups)) {
            return false;
        }

        return $workGroup->created_by === $user->id
            || $workGroup->members()
                ->where('users.id', $user->id)
                ->wherePivot('role', WorkGroupRole::Leader->value)
                ->exists();
    }

    public function delete(User $user, WorkGroup $workGroup): bool
    {
        return $this->update($user, $workGroup);
    }
}
