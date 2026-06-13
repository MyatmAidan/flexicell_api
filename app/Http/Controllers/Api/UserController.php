<?php

namespace App\Http\Controllers\Api;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\User\CreateUserRequest;
use App\Http\Requests\User\UpdateUserRequest;
use App\Http\Resources\UserResource;
use App\Services\User\UserServiceInterface;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function __construct(
        private UserServiceInterface $userService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $this->requirePermission($request, 'users.view');
        $paginator = $this->userService->getAll($request);

        return ApiResponse::withPagination(
            $paginator,
            UserResource::class,
            'All users retrieved.'
        );
    }

    public function store(CreateUserRequest $request): JsonResponse
    {
        $this->requirePermission($request, 'users.create');
        $user = $this->userService->create($request);

        return ApiResponse::created(
            UserResource::make($user),
            'User created successfully'
        );
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $this->requirePermission($request, 'users.view');
        $user = $this->userService->findById($id);

        if (! $user) {
            return ApiResponse::notFound('User not found');
        }

        return ApiResponse::success(
            UserResource::make($user),
            'User retrieved successfully'
        );
    }

    public function update(UpdateUserRequest $request, string $id): JsonResponse
    {
        $this->requirePermission($request, 'users.update');

        try {
            $user = $this->userService->update($id, $request);
        } catch (ModelNotFoundException) {
            return ApiResponse::notFound('User not found');
        }

        return ApiResponse::updated(
            UserResource::make($user),
            'User updated successfully'
        );
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $this->requirePermission($request, 'users.delete');

        $user = $this->userService->findById($id);
        if (! $user) {
            return ApiResponse::notFound('User not found');
        }

        $deleted = $this->userService->delete($id, $request);
        if (! $deleted) {
            return ApiResponse::notFound('User not found');
        }

        return ApiResponse::deleted('User deleted successfully');
    }
}
