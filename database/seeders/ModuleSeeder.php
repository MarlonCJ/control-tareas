<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\ModuleKey;
use App\Models\Module;
use Illuminate\Database\Seeder;

class ModuleSeeder extends Seeder
{
    public function run(): void
    {
        $modules = [
            [
                'key' => ModuleKey::Tasks,
                'sort_order' => 1,
            ],
            [
                'key' => ModuleKey::RecurringTasks,
                'sort_order' => 2,
            ],
            [
                'key' => ModuleKey::StudyPlanner,
                'sort_order' => 3,
            ],
            [
                'key' => ModuleKey::WorkGroups,
                'sort_order' => 4,
            ],
            [
                'key' => ModuleKey::Timeline,
                'sort_order' => 5,
            ],
        ];

        foreach ($modules as $definition) {
            /** @var ModuleKey $moduleKey */
            $moduleKey = $definition['key'];

            Module::query()->updateOrCreate(
                ['key' => $moduleKey->value],
                [
                    'name' => $moduleKey->label(),
                    'description' => $moduleKey->description(),
                    'is_active' => true,
                    'sort_order' => $definition['sort_order'],
                ],
            );
        }
    }
}
