<?php

declare(strict_types=1);

namespace App\Services\User;

use App\Models\Role;
use App\Models\User;
use App\Repositories\User\UserRepositoryInterface;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserService implements UserServiceInterface
{
    public function __construct(
        private UserRepositoryInterface $userRepository
    ) {}

    public function getAll(Request $request)
    {
        return $this->userRepository->getAll($request);
    }

    public function findById(int|string $id): ?User
    {
        return $this->userRepository->findById($id);
    }

    public function create(Request $request): User
    {
        $data = $request->validated();
        $role = Role::where('code', $data['role'] ?? 'staff')->first();

        DB::beginTransaction();
        try {
            $user = $this->userRepository->create([
                'role_id' => $role?->id,
                'name' => $data['name'],
                'email' => $data['email'],
                'username' => $data['username'] ?? explode('@', $data['email'])[0],
                'password' => Hash::make($data['password']),
                'phone' => $data['phone'] ?? null,
                'address' => $data['address'] ?? null,
                'status' => User::STATUS_ACTIVE,
                'is_primary_account' => false,
            ]);

            if ($role) {
                $user->assignRole($role);
            }

            DB::commit();

            return $user->load(['assignedRole', 'roles', 'permissions']);
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function update(int|string $id, Request $request): User
    {
        $user = $this->userRepository->findById($id);
        if (! $user) {
            throw new ModelNotFoundException('User not found');
        }

        $data = $request->validated();
        $role = Role::where('code', $data['role'])->first();

        $updateData = [
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'address' => $data['address'] ?? null,
            'role_id' => $role?->id,
        ];

        if (! empty($data['username'])) {
            $updateData['username'] = $data['username'];
        }

        if (! empty($data['password'])) {
            $updateData['password'] = Hash::make($data['password']);
        }

        DB::beginTransaction();
        try {
            $user = $this->userRepository->update($user, $updateData);

            if ($role) {
                $user->syncRoles([$role]);
            }

            DB::commit();

            return $user;
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function delete(int|string $id, Request $request): bool
    {
        return $this->userRepository->delete($id);
    }
}
