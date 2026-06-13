<?php

declare(strict_types=1);

namespace App\Repositories\Role;

use App\Models\Role;
use App\Utility;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;

class RoleRepository implements RoleRepositoryInterface
{
    public function getAll(Request $request)
    {
        $query = Role::query()->withCount('users');
        $query = Utility::applySearch($request, $query, ['name', 'code']);
        $query = Utility::applySort($request, $query, ['name', 'code', 'created_at'], 'created_at');
        $query = Utility::applyLatestTimestamp($request, $query);

        return Utility::applyPagination($request, $query, 15);
    }

    public function findById(int|string $id): ?Role
    {
        return Role::with(['permissions'])->withCount('users')->find($id);
    }

    public function findByIds(array $ids): Collection
    {
        if ($ids === []) {
            return new Collection;
        }

        return Role::whereIn('id', $ids)->get();
    }

    public function create(array $data): Role
    {
        return Role::create($data);
    }

    public function update(Role $role, array $data): Role
    {
        $role->update($data);

        return $role->fresh(['permissions']);
    }

    public function delete(int|string $id): bool
    {
        $role = Role::find($id);
        if (! $role) {
            return false;
        }

        return (bool) $role->delete();
    }

    public function syncPermissions(Role $role, array $permissionNames): Role
    {
        $role->syncPermissions($permissionNames);

        return $role->fresh(['permissions']);
    }
}
