<?php

declare(strict_types=1);

namespace App\Actions\Admin;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\ModuleAccessService;
use Illuminate\Support\Facades\DB;

readonly class CreateUserAction
{
    public function __construct(
        private ModuleAccessService $moduleAccessService,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @param  list<int>  $moduleIds
     */
    public function execute(array $data, array $moduleIds, User $actor): User
    {
        return DB::transaction(function () use ($data, $moduleIds, $actor): User {
            $user = User::query()->create([
                'name' => (string) $data['name'],
                'email' => (string) $data['email'],
                'password' => (string) $data['password'],
                'role' => UserRole::from((string) $data['role']),
                'is_active' => (bool) ($data['is_active'] ?? true),
                'timezone' => ! empty($data['timezone']) ? (string) $data['timezone'] : (string) config('app.timezone', 'UTC'),
            ]);

            $this->moduleAccessService->syncUserModules($user, $moduleIds, $actor);

            return $user;
        });
    }
}
