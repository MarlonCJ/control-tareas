<?php

declare(strict_types=1);

namespace App\Actions\WorkGroups;

use App\Enums\WorkGroupRole;
use App\Models\User;
use App\Models\WorkGroup;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

readonly class CreateWorkGroupAction
{
    /**
     * @param  array<string, mixed>  $data
     * @param  list<int>  $memberIds
     * @param  array<int|string, string>  $memberRoles
     */
    public function execute(array $data, array $memberIds, array $memberRoles, User $actor): WorkGroup
    {
        return DB::transaction(function () use ($data, $memberIds, $memberRoles, $actor): WorkGroup {
            $name = (string) $data['name'];
            $slug = $this->generateUniqueSlug($name);

            $group = WorkGroup::query()->create([
                'name' => $name,
                'slug' => $slug,
                'description' => isset($data['description']) ? (string) $data['description'] : null,
                'created_by' => $actor->id,
                'is_active' => (bool) ($data['is_active'] ?? true),
            ]);

            $now = Carbon::now();
            $syncPayload = [];

            foreach ($memberIds as $memberId) {
                $roleValue = $memberRoles[$memberId] ?? $memberRoles[(string) $memberId] ?? WorkGroupRole::Member->value;
                $role = WorkGroupRole::tryFrom($roleValue) ?? WorkGroupRole::Member;

                $syncPayload[$memberId] = [
                    'role' => $role->value,
                    'joined_at' => $now,
                ];
            }

            // Ensure creator is always a leader in the group
            $syncPayload[$actor->id] = [
                'role' => WorkGroupRole::Leader->value,
                'joined_at' => $now,
            ];

            $group->members()->sync($syncPayload);

            return $group;
        });
    }

    private function generateUniqueSlug(string $name): string
    {
        $base = Str::slug($name);
        $base = $base !== '' ? $base : 'grupo';
        $slug = $base;
        $counter = 2;

        while (WorkGroup::withTrashed()->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}
