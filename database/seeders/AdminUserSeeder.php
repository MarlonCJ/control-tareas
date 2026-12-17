<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Module;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $adminName = (string) config('control_tareas.admin.name');
        $adminEmail = (string) config('control_tareas.admin.email');
        $adminPassword = (string) config('control_tareas.admin.password');

        $admin = User::query()->updateOrCreate(
            ['email' => $adminEmail],
            [
                'name' => $adminName,
                'password' => $adminPassword,
                'role' => UserRole::Admin,
                'is_active' => true,
                'timezone' => (string) config('app.timezone', 'UTC'),
            ],
        );

        if ($admin->email_verified_at === null) {
            $admin->forceFill(['email_verified_at' => Carbon::now()])->save();
        }

        $moduleIds = Module::query()->pluck('id');
        $syncPayload = [];
        $now = Carbon::now();

        foreach ($moduleIds as $moduleId) {
            $syncPayload[$moduleId] = [
                'enabled' => true,
                'assigned_by' => $admin->id,
                'assigned_at' => $now,
            ];
        }

        $admin->modules()->sync($syncPayload);
    }
}
