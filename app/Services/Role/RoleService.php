<?php

declare(strict_types=1);

namespace App\Services\Role;

use App\Exceptions\CannotDeleteHasRelationsException;
use App\Models\Permission;
use App\Models\Role;
use App\Repositories\Role\RoleRepositoryInterface;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RoleService implements RoleServiceInterface
{
    public function __construct(
        private RoleRepositoryInterface $roleRepository
    ) {}

    public function getAll(Request $request)
    {
        return $this->roleRepository->getAll($request);
    }

    public function findById(int|string $id): ?Role
    {
        return $this->roleRepository->findById($id);
    }

    public function findForShow(int|string $id): ?Role
    {
        $role = $this->roleRepository->findById($id);
        if (! $role) {
            return null;
        }

        $allPermissions = Permission::where('guard_name', 'web')->orderBy('name')->get();
        $rolePermissions = $role->permissions->pluck('name')->toArray();
        $role->setAttribute(
            'grouped_permissions',
            $this->groupPermissions($allPermissions, $rolePermissions)
        );

        return $role;
    }

    public function create(Request $request): Role
    {
        $data = $request->validated();

        DB::beginTransaction();
        try {
            $role = $this->roleRepository->create([
                'name' => $data['name'],
                'code' => $data['code'] ?? str($data['name'])->slug()->value(),
                'guard_name' => 'web',
            ]);

            if (array_key_exists('permissions', $data)) {
                $role = $this->roleRepository->syncPermissions($role, $data['permissions'] ?? []);
            }

            DB::commit();

            return $role->loadCount('users');
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function update(int|string $id, Request $request): Role
    {
        $role = $this->roleRepository->findById($id);
        if (! $role) {
            throw new ModelNotFoundException('Role not found');
        }

        $data = $request->validated();

        DB::beginTransaction();
        try {
            $updateData = [];
            if (array_key_exists('name', $data)) {
                $updateData['name'] = $data['name'];
            }
            if (array_key_exists('code', $data)) {
                $updateData['code'] = $data['code'];
            }

            if ($updateData !== []) {
                $role = $this->roleRepository->update($role, $updateData);
            }

            // Always sync — passing [] clears all permissions when none are selected
            $role = $this->roleRepository->syncPermissions(
                $role,
                $request->input('permissions', [])
            );

            DB::commit();

            return $role->loadCount('users');
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function delete(int|string $id, Request $request): bool
    {
        $role = $this->roleRepository->findById($id);
        if (! $role) {
            return false;
        }

        if ($role->users()->count() > 0) {
            throw new CannotDeleteHasRelationsException(
                'Cannot delete role assigned to users'
            );
        }

        return $this->roleRepository->delete($id);
    }

    public function groupPermissions(iterable $permissions, array $selectedNames = []): array
    {
        $actionMap = [
            'view' => 'view',
            'create' => 'create',
            'update' => 'edit',
            'edit' => 'edit',
            'delete' => 'delete',
        ];

        $groups = [];

        foreach ($permissions as $perm) {
            $name = $perm->name;

            if (str_starts_with($name, 'menu.')) {
                $module = 'System Navigation';
                $action = 'other';
            } else {
                $dotPos = strpos($name, '.');
                if ($dotPos === false) {
                    $module = $name;
                    $action = 'other';
                } else {
                    $module = substr($name, 0, $dotPos);
                    $actionPart = strtolower(substr($name, $dotPos + 1));
                    $action = $actionMap[$actionPart] ?? 'other';
                }
            }

            $moduleKey = strtolower($module);
            if (! isset($groups[$moduleKey])) {
                $groups[$moduleKey] = [
                    'module' => $moduleKey,
                    'display_name' => str_replace(['_', '-'], ' ', ucfirst($moduleKey)),
                    'view' => null,
                    'create' => null,
                    'edit' => null,
                    'delete' => null,
                    'other' => [],
                ];
            }

            $permData = [
                'id' => $perm->id,
                'name' => $perm->name,
                'label' => $perm->label ?? $perm->name,
                'selected' => in_array($perm->name, $selectedNames, true),
            ];

            if ($action !== 'other' && $groups[$moduleKey][$action] === null) {
                $groups[$moduleKey][$action] = $permData;
            } else {
                $groups[$moduleKey]['other'][] = $permData;
            }
        }

        uksort($groups, function ($a, $b) {
            if ($a === 'system navigation') {
                return -1;
            }
            if ($b === 'system navigation') {
                return 1;
            }

            return strcmp($a, $b);
        });

        return array_values($groups);
    }
}
