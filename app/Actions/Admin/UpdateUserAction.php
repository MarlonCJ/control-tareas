<?php

declare(strict_types=1);

namespace App\Actions\Admin;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\ModuleAccessService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

readonly class UpdateUserAction
{
    public function __construct(
        private ModuleAccessService $moduleAccessService,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @param  list<int>  $moduleIds
     *
     * @throws ValidationException
     */
    public function execute(User $target, array $data, array $moduleIds, User $actor): User
    {
        $newRole = UserRole::from((string) $data['role']);
        $newActiveState = (bool) ($data['is_active'] ?? false);

        if ($actor->id === $target->id && ($newRole !== UserRole::Admin || ! $newActiveState)) {
            throw ValidationException::withMessages([
                'role' => 'No puedes quitarte el rol de administrador ni desactivar tu propia cuenta.',
            ]);
        }

        return DB::transaction(function () use ($target, $data, $newRole, $newActiveState, $moduleIds, $actor): User {
            $payload = [
                'name' => (string) $data['name'],
                'email' => (string) $data['email'],
                'role' => $newRole,
                'is_active' => $newActiveState,
                'timezone' => ! empty($data['timezone']) ? (string) $data['timezone'] : (string) config('app.timezone', 'UTC'),
            ];

            if (! empty($data['password'])) {
                $payload['password'] = (string) $data['password'];
            }

            $target->update($payload);

            $this->moduleAccessService->syncUserModules($target, $moduleIds, $actor);

            return $target->refresh();
        });
    }
}
