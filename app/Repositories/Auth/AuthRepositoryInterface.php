<?php

declare(strict_types=1);

namespace App\Repositories\Auth;

use App\Models\User;

interface AuthRepositoryInterface
{
    public function findUserByIdentifier(string $email): ?User;
}
