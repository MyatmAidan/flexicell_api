<?php

namespace App\Http\Controllers\Api;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Profile\ChangePasswordRequest;
use App\Http\Requests\Profile\UpdateProfilePhotoRequest;
use App\Http\Requests\Profile\UpdateProfileRequest;
use App\Http\Resources\UserResource;
use App\Services\Profile\ProfileServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ProfileController extends Controller
{
    public function __construct(
        private ProfileServiceInterface $profileService
    ) {}

    public function show(Request $request): JsonResponse
    {
        $user = $this->profileService->getProfile($request->user());

        return ApiResponse::success(
            UserResource::make($user),
            'Profile retrieved successfully'
        );
    }

    public function update(UpdateProfileRequest $request): JsonResponse
    {
        $user = $this->profileService->updateProfile($request->user(), $request);

        return ApiResponse::updated(
            UserResource::make($user),
            'Profile updated successfully'
        );
    }

    public function updatePhoto(UpdateProfilePhotoRequest $request): JsonResponse
    {
        $user = $this->profileService->updatePhoto($request->user(), $request);

        return ApiResponse::updated(
            UserResource::make($user),
            'Profile photo updated'
        );
    }

    public function removePhoto(Request $request): JsonResponse
    {
        $user = $this->profileService->removePhoto($request->user());

        return ApiResponse::updated(
            UserResource::make($user),
            'Profile photo removed'
        );
    }

    public function changePassword(ChangePasswordRequest $request): JsonResponse
    {
        try {
            $this->profileService->changePassword($request->user(), $request);
        } catch (ValidationException $e) {
            return ApiResponse::validationError($e->errors(), $e->getMessage());
        }

        return ApiResponse::success(null, 'Password changed successfully');
    }
}
