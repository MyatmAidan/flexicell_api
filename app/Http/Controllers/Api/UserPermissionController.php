<?php

namespace App\Http\Controllers\Api;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\UserPermission\UpdateUserPermissionsRequest;
use App\Http\Resources\UserResource;
use App\Services\UserPermission\UserPermissionServiceInterface;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserPermissionController extends Controller
{
    public function __construct(
        private UserPermissionServiceInterface $userPermissionService
    ) {}

    public function show(Request $request, string $id): JsonResponse
    {
        $this->requirePermission($request, 'users.update');
        $result = $this->userPermissionService->getPermissionsForUser($id);

        if (! $result) {
            return ApiResponse::notFound('User not found');
        }

        return ApiResponse::success([
            'user' => UserResource::make($result['user']),
            'grouped_permissions' => $result['grouped_permissions'],
        ], 'User permissions retrieved successfully');
    }

    public function update(UpdateUserPermissionsRequest $request, string $id): JsonResponse
    {
        $this->requirePermission($request, 'users.update');

        try {
            $user = $this->userPermissionService->updateOverrides(
                $id,
                $request->validated('permissions', [])
            );
        } catch (ModelNotFoundException) {
            return ApiResponse::notFound('User not found');
        }

        return ApiResponse::updated(
            UserResource::make($user),
            "Permissions updated for {$user->name}."
        );
    }
}
