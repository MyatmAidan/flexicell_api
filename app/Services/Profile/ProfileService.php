<?php

declare(strict_types=1);

namespace App\Services\Profile;

use App\Models\User;
use App\Utility;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class ProfileService implements ProfileServiceInterface
{
    public function getProfile(User $user): User
    {
        return $user->load('assignedRole');
    }

    public function updateProfile(User $user, Request $request): User
    {
        $user->update($request->validated());

        return $user->fresh(['assignedRole']);
    }

    public function updatePhoto(User $user, Request $request): User
    {
        Utility::fileDelete($user->profile_photo);

        $path = Utility::storeUploadedFile(
            $request->file('profile_photo'),
            'profile_photos'
        );

        $user->update(['profile_photo' => $path]);

        return $user->fresh(['assignedRole']);
    }

    public function removePhoto(User $user): User
    {
        Utility::fileDelete($user->profile_photo);
        $user->update(['profile_photo' => null]);

        return $user->fresh(['assignedRole']);
    }

    public function changePassword(User $user, Request $request): void
    {
        $data = $request->validated();

        if (! Hash::check($data['current_password'], $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => ['Current password is incorrect.'],
            ]);
        }

        $user->update(['password' => $data['password']]);
    }
}
