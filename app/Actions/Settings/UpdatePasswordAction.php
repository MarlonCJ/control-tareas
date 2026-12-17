<?php

declare(strict_types=1);

namespace App\Actions\Settings;

use App\Models\User;

readonly class UpdatePasswordAction
{
    public function execute(User $user, string $newPassword): void
    {
        $user->update([
            'password' => $newPassword,
        ]);
    }
}
