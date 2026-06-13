<?php

declare(strict_types=1);

namespace App\Repositories\Auth;

use App\Models\User;

class AuthRepository implements AuthRepositoryInterface
{
    public function findUserByIdentifier(string $email): ?User
    {
        return User::query()
            ->where('email', $email)
            ->orWhere('username', $email)
            ->first();
    }
}
