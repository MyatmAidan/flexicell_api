<?php

namespace App\Http\Controllers\Api;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Http\Resources\UserResource;
use App\Services\Auth\AuthServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function __construct(
        private AuthServiceInterface $authService
    ) {}

    public function login(LoginRequest $request): JsonResponse
    {
        $result = $this->authService->login($request->validated());

        if (! $result['success']) {
            return ApiResponse::validationError($result['errors']);
        }

        $user = $result['user'];
        $this->syncSpatieRoleFromAssignedRole($user);
        $user->load(['permissions', 'roles', 'assignedRole', 'customerProfile']);

        return ApiResponse::success([
            'user' => UserResource::make($user),
            'token' => base64_encode($result['token']),
            'token_type' => $result['token_type'],
        ], 'Login successful.');
    }

    public function register(RegisterRequest $request): JsonResponse
    {
        $result = $this->authService->register($request->validated());

        $user = $result['user'];
        $this->syncSpatieRoleFromAssignedRole($user);
        $user->load(['permissions', 'roles', 'assignedRole', 'customerProfile']);

        return ApiResponse::created([
            'user' => UserResource::make($user),
            'token' => base64_encode($result['token']),
            'token_type' => $result['token_type'],
        ], 'Registration successful.');
    }

    public function forgotPassword(ForgotPasswordRequest $request): JsonResponse
    {
        $result = $this->authService->forgotPassword($request->validated());

        if (! $result['success']) {
            return ApiResponse::validationError($result['errors']);
        }

        return ApiResponse::success(null, $result['message']);
    }

    public function resetPassword(ResetPasswordRequest $request): JsonResponse
    {
        $result = $this->authService->resetPassword($request->validated());

        if (! $result['success']) {
            return ApiResponse::validationError($result['errors']);
        }

        return ApiResponse::success(null, $result['message']);
    }

    public function logout(Request $request): JsonResponse
    {
        $this->authService->logout($request->user());

        return ApiResponse::success(null, 'Logged out successfully.');
    }

    public function user(Request $request): JsonResponse
    {
        $user = $request->user();
        $this->syncSpatieRoleFromAssignedRole($user);
        $user->load(['permissions', 'roles', 'assignedRole', 'customerProfile']);

        return ApiResponse::success(
            UserResource::make($user),
            'Authenticated user retrieved.'
        );
    }

    private function syncSpatieRoleFromAssignedRole($user): void
    {
        if ($user->role_id && $user->roles()->count() === 0 && $user->assignedRole?->name) {
            $user->syncRoles([$user->assignedRole->name]);
        }
    }
}
