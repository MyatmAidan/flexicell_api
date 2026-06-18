<?php

declare(strict_types=1);

namespace App\Services\PhoneModel;

use App\Models\Phone_model;
use App\Repositories\PhoneModel\PhoneModelRepositoryInterface;
use App\Services\InventoryExcelService;
use App\Support\ExcelImportResult;
use App\Support\ImageHelper;
use App\Support\VariantStock;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PhoneModelService implements PhoneModelServiceInterface
{
    public function __construct(
        private PhoneModelRepositoryInterface $phoneModelRepository,
        private InventoryExcelService $excelService
    ) {}

    public function getAll(Request $request)
    {
        return $this->phoneModelRepository->getAll($request);
    }

    public function findById(int|string $id): ?Phone_model
    {
        return $this->phoneModelRepository->findById($id);
    }

    public function create(Request $request): Phone_model
    {
        $data = $request->validated();

        return DB::transaction(function () use ($request, $data) {
            $this->syncColorOptions($data['available_color'] ?? null);

            $phoneModel = $this->phoneModelRepository->create([
                'model_name' => $data['name'],
                'brand_id' => $data['brand_id'],
                'category_id' => $data['category_id'] ?? null,
                'processor' => $data['processor'],
                'battery_capacity' => $data['battery_capacity'],
                'release_year' => $data['release_year'] ?? null,
                'description' => $data['description'] ?? null,
                'available_color' => $data['available_color'] ?? null,
                'image' => ImageHelper::processImageArray(
                    ImageHelper::resolveRequestImages($request),
                    'phone_model'
                ),
            ]);

            return $phoneModel;
        });
    }

    public function update(int|string $id, Request $request): Phone_model
    {
        $phoneModel = $this->phoneModelRepository->findById($id);
        if (! $phoneModel) {
            throw new ModelNotFoundException('Phone model not found');
        }

        $data = $request->validated();

        return DB::transaction(function () use ($request, $data, $phoneModel) {
            $this->syncColorOptions($data['available_color'] ?? null);

            return $this->phoneModelRepository->update($phoneModel, [
                'model_name' => $data['name'],
                'brand_id' => $data['brand_id'],
                'category_id' => $data['category_id'] ?? null,
                'processor' => $data['processor'],
                'battery_capacity' => $data['battery_capacity'],
                'release_year' => $data['release_year'] ?? null,
                'description' => $data['description'] ?? null,
                'available_color' => $data['available_color'] ?? null,
                'image' => ImageHelper::mergeImageUpdates(
                    $phoneModel->image,
                    ImageHelper::requestHasImages($request)
                        ? ImageHelper::resolveRequestImages($request)
                        : null,
                    'phone_model'
                ),
            ]);
        });
    }

    public function delete(int|string $id): bool
    {
        $phoneModel = $this->phoneModelRepository->findById($id);
        if (! $phoneModel) {
            return false;
        }

        ImageHelper::deleteImages(
            is_array($phoneModel->image) ? $phoneModel->image : null,
            'phone_model'
        );

        return $this->phoneModelRepository->delete($id);
    }

    public function export(): BinaryFileResponse
    {
        return $this->excelService->exportPhoneModels();
    }

    public function template(): BinaryFileResponse
    {
        return $this->excelService->templatePhoneModels();
    }

    public function import(UploadedFile $file): ExcelImportResult
    {
        return $this->excelService->importPhoneModels($file);
    }

    /**
     * @param  array<int, array{name?: string, value?: string}>|null  $colors
     */
    private function syncColorOptions(?array $colors): void
    {
        if ($colors === null) {
            return;
        }

        foreach ($colors as $color) {
            if (isset($color['name'], $color['value'])) {
                VariantStock::getOrCreateColorOption($color['name'], $color['value']);
            }
        }
    }
}
