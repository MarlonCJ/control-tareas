<?php

declare(strict_types=1);

namespace App\Actions\Settings;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

readonly class UpdateProfileAction
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(User $user, array $data, ?UploadedFile $avatar = null, bool $removeAvatar = false): User
    {
        $avatarPath = $user->avatar_path;

        if ($removeAvatar && $avatarPath !== null) {
            Storage::disk('public')->delete($avatarPath);
            $avatarPath = null;
        }

        if ($avatar !== null) {
            if ($avatarPath !== null) {
                Storage::disk('public')->delete($avatarPath);
            }
            $avatarPath = $avatar->store('avatars', 'public');
        }

        $user->update([
            'name' => (string) $data['name'],
            'email' => (string) $data['email'],
            'avatar_path' => $avatarPath,
        ]);

        return $user->refresh();
    }
}
