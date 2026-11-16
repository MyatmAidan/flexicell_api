<?php

declare(strict_types=1);

namespace App\Services\Device;

use App\Models\Device;
use App\Repositories\Device\DeviceRepositoryInterface;
use App\Services\InventoryExcelService;
use App\Support\ExcelImportResult;
use App\Support\ImageHelper;
use App\Support\VariantStock;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DeviceService implements DeviceServiceInterface
{
    public function __construct(
        private DeviceRepositoryInterface $deviceRepository,
        private InventoryExcelService $excelService
    ) {}

    public function getAll(Request $request)
    {
        return $this->deviceRepository->getAll($request);
    }

    public function findById(int|string $id): ?Device
    {
        return $this->deviceRepository->findById($id);
    }

    public function create(Request $request): Device
    {
        $data = $request->validated();

        return DB::transaction(function () use ($request, $data) {
            $colorOptionId = isset($data['color_option_id']) && $data['color_option_id'] !== ''
                ? (int) $data['color_option_id']
                : null;
            if ($request->filled('new_color_name')) {
                $colorOptionId = VariantStock::getOrCreateColorOption(
                    $request->input('new_color_name'),
                    $request->input('new_color_value')
                );
            }

            $variantId = VariantStock::findOrCreateVariantId(
                (int) $data['product_id'],
                (int) $data['ram_option_id'],
                (int) $data['storage_option_id'],
                $colorOptionId
            );

            return $this->deviceRepository->create([
                'product_variant_id' => $variantId,
                'imei' => $data['imei'],
                'warranty_id' => isset($data['warranty_id']) && $data['warranty_id'] !== ''
                    ? (int) $data['warranty_id']
                    : null,
                'battery_percentage' => $data['battery_percentage'],
                'condition_grade' => $data['condition_grade'],
                'status' => $data['status'] ?? 'available',
                'purchase_price' => $data['purchase_price'] ?? null,
                'selling_price' => $data['selling_price'] ?? null,
                'image' => ImageHelper::processImageArray(
                    ImageHelper::resolveRequestImages($request),
                    'devices'
                ),
            ]);
        });
    }

    public function update(int|string $id, Request $request): Device
    {
        $device = $this->deviceRepository->findById($id);
        if (! $device) {
            throw new ModelNotFoundException('Device not found');
        }

        $data = $request->validated();

        return DB::transaction(function () use ($request, $data, $device) {
            $colorOptionId = isset($data['color_option_id']) && $data['color_option_id'] !== ''
                ? (int) $data['color_option_id']
                : null;
            if ($request->filled('new_color_name')) {
                $colorOptionId = VariantStock::getOrCreateColorOption(
                    $request->input('new_color_name'),
                    $request->input('new_color_value')
                );
            }

            $variantId = VariantStock::findOrCreateVariantId(
                (int) $data['product_id'],
                (int) $data['ram_option_id'],
                (int) $data['storage_option_id'],
                $colorOptionId
            );

            return $this->deviceRepository->update($device, [
                'product_variant_id' => $variantId,
                'imei' => $data['imei'],
                'warranty_id' => isset($data['warranty_id']) && $data['warranty_id'] !== ''
                    ? (int) $data['warranty_id']
                    : null,
                'battery_percentage' => $data['battery_percentage'],
                'condition_grade' => $data['condition_grade'],
                'status' => $data['status'] ?? 'available',
                'purchase_price' => $data['purchase_price'] ?? null,
                'selling_price' => $data['selling_price'] ?? null,
                'image' => ImageHelper::mergeImageUpdates(
                    $device->image,
                    ImageHelper::requestHasImages($request)
                        ? ImageHelper::resolveRequestImages($request)
                        : null,
                    'devices'
                ),
            ]);
        });
    }

    public function delete(int|string $id): bool
    {
        $device = $this->deviceRepository->findById($id);
        if (! $device) {
            return false;
        }

        ImageHelper::deleteImages(
            is_array($device->image) ? $device->image : null,
            'devices'
        );

        return $this->deviceRepository->delete($id);
    }

    public function export(): BinaryFileResponse
    {
        return $this->excelService->exportDevices();
    }

    public function template(): BinaryFileResponse
    {
        return $this->excelService->templateDevices();
    }

    public function import(UploadedFile $file): ExcelImportResult
    {
        return $this->excelService->importDevices($file);
    }
}
