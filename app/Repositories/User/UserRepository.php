<?php

declare(strict_types=1);

namespace App\Repositories\User;

use App\Models\User;
use App\Utility;
use Illuminate\Http\Request;

class UserRepository implements UserRepositoryInterface
{
    public function getAll(Request $request)
    {
        $query = User::query()->with('assignedRole');
        $query = Utility::applySearch($request, $query, ['name', 'email', 'username', 'phone', 'assignedRole.name']);
        $query = Utility::applySort($request, $query, ['name', 'email', 'username', 'created_at'], 'created_at');
        $query = Utility::applyFilter($request, $query, ['role_id', 'status']);
        $query = Utility::applyLatestTimestamp($request, $query);

        return Utility::applyPagination($request, $query, 15);
    }

    public function findById(int|string $id): ?User
    {
        return User::with(['assignedRole', 'roles', 'permissions'])->find($id);
    }

    public function create(array $data): User
    {
        return User::create($data);
    }

    public function update(User $user, array $data): User
    {
        $user->update($data);

        return $user->fresh(['assignedRole', 'roles', 'permissions']);
    }

    public function delete(int|string $id): bool
    {
        $user = User::find($id);
        if (! $user) {
            return false;
        }

        return (bool) $user->delete();
    }
}
