<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\Permission;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Exceptions\PermissionDoesNotExist;

trait AppliesUserPermissionOverrides
{
    /**
     * @param  string|int|\Spatie\Permission\Contracts\Permission|\BackedEnum  $permission
     */
    public function permissionAllowsWithOverrides($permission, $guardName = null): bool
    {
        $guardName = $guardName ?? $this->getDefaultGuardName();

        try {
            $permissionModel = $this->filterPermission($permission, $guardName);
        } catch (PermissionDoesNotExist) {
            return false;
        }

        $override = DB::table('user_permissions')
            ->where('user_id', $this->id)
            ->where('permission_id', $permissionModel->id)
            ->value('type');

        if ($override === 'grant') {
            return true;
        }

        if ($override === 'revoke') {
            return false;
        }

        return $this->hasDirectPermission($permissionModel) || $this->hasPermissionViaRole($permissionModel);
    }

    public function hasPermission(string $permission): bool
    {
        return $this->hasPermissionTo($permission);
    }

    /**
     * @return Collection<int, Permission>
     */
    public function getEffectivePermissions(): Collection
    {
        $effectiveIds = collect($this->getAllPermissionsWithStatus())
            ->filter(fn (array $perm) => $perm['effective'])
            ->pluck('id');

        return Permission::query()
            ->whereIn('id', $effectiveIds)
            ->orderBy('name')
            ->get();
    }
}
