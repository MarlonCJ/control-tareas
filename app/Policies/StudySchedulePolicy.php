<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\ModuleKey;
use App\Models\StudySchedule;
use App\Models\User;

class StudySchedulePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasModule(ModuleKey::StudyPlanner);
    }

    public function view(User $user, StudySchedule $studySchedule): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $user->hasModule(ModuleKey::StudyPlanner) && $studySchedule->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->hasModule(ModuleKey::StudyPlanner);
    }

    public function update(User $user, StudySchedule $studySchedule): bool
    {
        return $this->view($user, $studySchedule);
    }

    public function delete(User $user, StudySchedule $studySchedule): bool
    {
        return $this->view($user, $studySchedule);
    }
}
