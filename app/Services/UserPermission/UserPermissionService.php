<?php

declare(strict_types=1);

namespace App\Services\UserPermission;

use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

class UserPermissionService implements UserPermissionServiceInterface
{
    public function findUser(int|string $id): ?User
    {
        return User::with('assignedRole')->find($id);
    }

    public function getPermissionsForUser(int|string $id): ?array
    {
        $user = $this->findUser($id);
        if (! $user) {
            return null;
        }

        $permissions = $user->getAllPermissionsWithStatus();

        return [
            'user' => $user,
            'grouped_permissions' => $this->groupPermissions($permissions),
        ];
    }

    public function updateOverrides(int|string $id, array $permissions): User
    {
        $user = User::find($id);
        if (! $user) {
            throw new ModelNotFoundException('User not found');
        }

        DB::beginTransaction();
        try {
            DB::table('user_permissions')->where('user_id', $user->id)->delete();

            $rows = [];
            foreach ($permissions as $permId => $type) {
                if (in_array($type, ['grant', 'revoke'], true)) {
                    $rows[] = [
                        'user_id' => $user->id,
                        'permission_id' => $permId,
                        'type' => $type,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }
            }

            if ($rows !== []) {
                DB::table('user_permissions')->insert($rows);
            }

            DB::commit();

            return $user->fresh(['assignedRole', 'roles', 'permissions']);
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * @param  list<array<string, mixed>>  $permissions
     * @return list<array<string, mixed>>
     */
    private function groupPermissions(array $permissions): array
    {
        $actionMap = [
            'view' => 'view',
            'create' => 'create',
            'update' => 'edit',
            'edit' => 'edit',
            'delete' => 'delete',
            'manage' => 'edit',
        ];

        $groups = [];

        foreach ($permissions as $perm) {
            $name = $perm['name'];
            $dotPos = strpos($name, '.');

            if ($dotPos === false) {
                $module = $name;
                $action = 'other';
            } else {
                $module = substr($name, 0, $dotPos);
                $actionPart = strtolower(substr($name, $dotPos + 1));
                $action = $actionMap[$actionPart] ?? 'other';
            }

            if (! isset($groups[$module])) {
                $groups[$module] = [
                    'module' => $module,
                    'display_name' => str_replace(['_', '-'], ' ', ucfirst($module)),
                    'view' => null,
                    'create' => null,
                    'edit' => null,
                    'delete' => null,
                    'other' => [],
                ];
            }

            if ($action !== 'other' && $groups[$module][$action] === null) {
                $groups[$module][$action] = $perm;
            } else {
                $groups[$module]['other'][] = $perm;
            }
        }

        ksort($groups);

        return array_values($groups);
    }
}
