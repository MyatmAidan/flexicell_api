<?php

namespace App\Http\Controllers\Api;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\ImportExcelRequest;
use App\Http\Requests\PhoneModel\CreatePhoneModelRequest;
use App\Http\Requests\PhoneModel\UpdatePhoneModelRequest;
use App\Http\Resources\PhoneModelResource;
use App\Services\PhoneModel\PhoneModelServiceInterface;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PhoneModelController extends Controller
{
    public function __construct(
        private PhoneModelServiceInterface $phoneModelService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $this->requirePermission($request, 'phone_models.view');
        $paginator = $this->phoneModelService->getAll($request);

        return ApiResponse::withPagination(
            $paginator,
            PhoneModelResource::class,
            'Phone models retrieved successfully.'
        );
    }

    public function store(CreatePhoneModelRequest $request): JsonResponse
    {
        $this->requirePermission($request, 'phone_models.create');
        $phoneModel = $this->phoneModelService->create($request);

        return ApiResponse::created(
            PhoneModelResource::make($phoneModel),
            'Phone model created successfully'
        );
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $this->requirePermission($request, 'phone_models.view');
        $phoneModel = $this->phoneModelService->findById($id);

        if (! $phoneModel) {
            return ApiResponse::notFound('Phone model not found');
        }

        return ApiResponse::success(
            PhoneModelResource::make($phoneModel),
            'Phone model retrieved successfully'
        );
    }

    public function update(UpdatePhoneModelRequest $request, string $id): JsonResponse
    {
        $this->requirePermission($request, 'phone_models.update');

        try {
            $phoneModel = $this->phoneModelService->update($id, $request);
        } catch (ModelNotFoundException) {
            return ApiResponse::notFound('Phone model not found');
        }

        return ApiResponse::updated(
            PhoneModelResource::make($phoneModel),
            'Phone model updated successfully'
        );
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $this->requirePermission($request, 'phone_models.delete');

        if (! $this->phoneModelService->delete($id)) {
            return ApiResponse::notFound('Phone model not found');
        }

        return ApiResponse::deleted('Phone model deleted successfully');
    }

    public function export(Request $request): BinaryFileResponse
    {
        $this->requirePermission($request, 'phone_models.view');

        return $this->phoneModelService->export();
    }

    public function template(Request $request): BinaryFileResponse
    {
        $this->requirePermission($request, 'phone_models.view');

        return $this->phoneModelService->template();
    }

    public function import(ImportExcelRequest $request): JsonResponse
    {
        $this->requirePermission($request, 'phone_models.create');
        $result = $this->phoneModelService->import($request->file('file'));
        $payload = $result->toArray();
        $code = ($result->created + $result->updated) > 0 ? 200 : (count($result->errors) > 0 ? 422 : 200);

        return ApiResponse::success($payload, $payload['message'], $code);
    }
}
