<?php

namespace App\Http\Controllers\Api;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Device\CreateDeviceRequest;
use App\Http\Requests\Device\UpdateDeviceRequest;
use App\Http\Requests\ImportExcelRequest;
use App\Http\Resources\DeviceResource;
use App\Services\Device\DeviceServiceInterface;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DeviceController extends Controller
{
    public function __construct(
        private DeviceServiceInterface $deviceService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $this->requirePermission($request, 'devices.view');
        $paginator = $this->deviceService->getAll($request);

        return ApiResponse::withPagination(
            $paginator,
            DeviceResource::class,
            'Devices retrieved successfully.'
        );
    }

    public function store(CreateDeviceRequest $request): JsonResponse
    {
        $this->requirePermission($request, 'devices.create');
        $device = $this->deviceService->create($request);

        return ApiResponse::created(
            DeviceResource::make($device),
            'Device created successfully'
        );
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $this->requirePermission($request, 'devices.view');
        $device = $this->deviceService->findById($id);

        if (! $device) {
            return ApiResponse::notFound('Device not found');
        }

        return ApiResponse::success(
            DeviceResource::make($device),
            'Device retrieved successfully'
        );
    }

    public function update(UpdateDeviceRequest $request, string $id): JsonResponse
    {
        $this->requirePermission($request, 'devices.update');

        try {
            $device = $this->deviceService->update($id, $request);
        } catch (ModelNotFoundException) {
            return ApiResponse::notFound('Device not found');
        }

        return ApiResponse::updated(
            DeviceResource::make($device),
            'Device updated successfully'
        );
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $this->requirePermission($request, 'devices.delete');

        if (! $this->deviceService->delete($id)) {
            return ApiResponse::notFound('Device not found');
        }

        return ApiResponse::deleted('Device deleted successfully');
    }

    public function export(Request $request): BinaryFileResponse
    {
        $this->requirePermission($request, 'devices.view');

        return $this->deviceService->export();
    }

    public function template(Request $request): BinaryFileResponse
    {
        $this->requirePermission($request, 'devices.view');

        return $this->deviceService->template();
    }

    public function import(ImportExcelRequest $request): JsonResponse
    {
        $this->requirePermission($request, 'devices.create');
        $result = $this->deviceService->import($request->file('file'));
        $payload = $result->toArray();
        $code = ($result->created + $result->updated) > 0 ? 200 : (count($result->errors) > 0 ? 422 : 200);

        return ApiResponse::success($payload, $payload['message'], $code);
    }
}
