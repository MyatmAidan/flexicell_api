<?php

declare(strict_types=1);

namespace App\Services\UserPermission;

use App\Models\User;

interface UserPermissionServiceInterface
{
    public function findUser(int|string $id): ?User;

    /**
     * @return array{user: User, grouped_permissions: array<int, array<string, mixed>>}
     */
    public function getPermissionsForUser(int|string $id): ?array;

    /**
     * @param  array<string, string>  $permissions  permission_id => inherit|grant|revoke
     */
    public function updateOverrides(int|string $id, array $permissions): User;
}
