<?php

declare(strict_types=1);

namespace App\Services\Profile;

use App\Models\User;
use Illuminate\Http\Request;

interface ProfileServiceInterface
{
    public function getProfile(User $user): User;

    public function updateProfile(User $user, Request $request): User;

    public function updatePhoto(User $user, Request $request): User;

    public function removePhoto(User $user): User;

    public function changePassword(User $user, Request $request): void;
}
