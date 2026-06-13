<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\CannotDeleteHasRelationsException;
use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Role\CreateRoleRequest;
use App\Http\Requests\Role\UpdateRoleRequest;
use App\Http\Resources\RoleResource;
use App\Services\Role\RoleServiceInterface;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RoleController extends Controller
{
    public function __construct(
        private RoleServiceInterface $roleService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $this->requirePermission($request, 'roles.view');
        $paginator = $this->roleService->getAll($request);

        return ApiResponse::withPagination(
            $paginator,
            RoleResource::class,
            'All roles retrieved.'
        );
    }

    public function store(CreateRoleRequest $request): JsonResponse
    {
        $this->requirePermission($request, 'roles.create');
        $role = $this->roleService->create($request);

        return ApiResponse::created(
            RoleResource::make($role),
            'Role created successfully'
        );
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $this->requirePermission($request, 'roles.view');
        $role = $this->roleService->findForShow($id);

        if (! $role) {
            return ApiResponse::notFound('Role not found');
        }

        return ApiResponse::success(
            RoleResource::make($role),
            'Role retrieved successfully'
        );
    }

    public function update(UpdateRoleRequest $request, string $id): JsonResponse
    {
        $this->requirePermission($request, 'roles.update');

        try {
            $role = $this->roleService->update($id, $request);
        } catch (ModelNotFoundException) {
            return ApiResponse::notFound('Role not found');
        }

        return ApiResponse::updated(
            RoleResource::make($role),
            'Role updated successfully'
        );
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $this->requirePermission($request, 'roles.delete');

        $role = $this->roleService->findById($id);
        if (! $role) {
            return ApiResponse::notFound('Role not found');
        }

        try {
            $deleted = $this->roleService->delete($id, $request);
        } catch (CannotDeleteHasRelationsException $e) {
            return ApiResponse::conflict($e->getMessage());
        }

        if (! $deleted) {
            return ApiResponse::notFound('Role not found');
        }

        return ApiResponse::deleted('Role deleted successfully');
    }
}
