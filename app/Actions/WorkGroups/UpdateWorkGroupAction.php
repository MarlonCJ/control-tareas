<?php

declare(strict_types=1);

namespace App\Actions\WorkGroups;

use App\Enums\WorkGroupRole;
use App\Models\WorkGroup;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

readonly class UpdateWorkGroupAction
{
    /**
     * @param  array<string, mixed>  $data
     * @param  list<int>  $memberIds
     * @param  array<int|string, string>  $memberRoles
     */
    public function execute(WorkGroup $workGroup, array $data, array $memberIds, array $memberRoles): WorkGroup
    {
        return DB::transaction(function () use ($workGroup, $data, $memberIds, $memberRoles): WorkGroup {
            $workGroup->update([
                'name' => (string) $data['name'],
                'description' => isset($data['description']) ? (string) $data['description'] : null,
                'is_active' => (bool) ($data['is_active'] ?? true),
            ]);

            $now = Carbon::now();
            $existingJoinedAt = $workGroup->members()
                ->pluck('work_group_user.joined_at', 'users.id')
                ->all();

            $syncPayload = [];

            foreach ($memberIds as $memberId) {
                $roleValue = $memberRoles[$memberId] ?? $memberRoles[(string) $memberId] ?? WorkGroupRole::Member->value;
                $role = WorkGroupRole::tryFrom($roleValue) ?? WorkGroupRole::Member;

                $syncPayload[$memberId] = [
                    'role' => $role->value,
                    'joined_at' => $existingJoinedAt[$memberId] ?? $now,
                ];
            }

            if (! isset($syncPayload[$workGroup->created_by])) {
                $syncPayload[$workGroup->created_by] = [
                    'role' => WorkGroupRole::Leader->value,
                    'joined_at' => $existingJoinedAt[$workGroup->created_by] ?? $now,
                ];
            }

            $workGroup->members()->sync($syncPayload);

            return $workGroup->refresh();
        });
    }
}
