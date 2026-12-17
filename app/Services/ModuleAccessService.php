<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Module;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

readonly class ModuleAccessService
{
    /**
     * @return Collection<int, Module>
     */
    public function getEnabledModulesFor(User $user): Collection
    {
        if ($user->isAdmin()) {
            return Module::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->get();
        }

        return $user->modules()
            ->where('modules.is_active', true)
            ->wherePivot('enabled', true)
            ->orderBy('modules.sort_order')
            ->get();
    }

    /**
     * @param  list<int>  $enabledModuleIds
     */
    public function syncUserModules(User $target, array $enabledModuleIds, User $actor): void
    {
        $allModuleIds = Module::query()->pluck('id')->all();
        $enabledLookup = array_flip(array_map('intval', $enabledModuleIds));
        $now = Carbon::now();
        $syncPayload = [];

        foreach ($allModuleIds as $moduleId) {
            $syncPayload[$moduleId] = [
                'enabled' => isset($enabledLookup[$moduleId]),
                'assigned_by' => $actor->id,
                'assigned_at' => $now,
            ];
        }

        $target->modules()->sync($syncPayload);
    }
}
