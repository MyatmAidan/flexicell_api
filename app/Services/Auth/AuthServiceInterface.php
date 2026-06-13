<?php

declare(strict_types=1);

namespace App\Services\Auth;

use App\Models\User;

interface AuthServiceInterface
{
    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function login(array $data): array;

    /**
     * @return array<string, mixed>
     */
    public function logout(User $user): array;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function register(array $data): array;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function forgotPassword(array $data): array;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function resetPassword(array $data): array;
}
