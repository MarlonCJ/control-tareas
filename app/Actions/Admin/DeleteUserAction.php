<?php

declare(strict_types=1);

namespace App\Actions\Admin;

use App\Models\User;
use Illuminate\Validation\ValidationException;

readonly class DeleteUserAction
{
    /**
     * @throws ValidationException
     */
    public function execute(User $target, User $actor): void
    {
        if ($actor->id === $target->id) {
            throw ValidationException::withMessages([
                'user' => 'No puedes eliminar tu propia cuenta de administrador.',
            ]);
        }

        $target->delete();
    }
}
