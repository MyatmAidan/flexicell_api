<?php

declare(strict_types=1);

namespace App\Services\Product;

use App\Models\Device;
use App\Models\Product;
use App\Models\SecondPhonePurchase;
use App\Repositories\Product\ProductRepositoryInterface;
use App\Services\InventoryExcelService;
use App\Support\ExcelImportResult;
use App\Support\ImageHelper;
use App\Support\VariantStock;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ProductService implements ProductServiceInterface
{
    public function __construct(
        private ProductRepositoryInterface $productRepository,
        private InventoryExcelService $excelService
    ) {}

    public function getAll(Request $request)
    {
        return $this->productRepository->getAll($request);
    }

    public function findById(int|string $id): ?Product
    {
        return $this->productRepository->findById($id);
    }

    public function create(Request $request): Product
    {
        $data = $request->validated();

        return DB::transaction(function () use ($request, $data) {
            $imageFiles = ImageHelper::processImageArray(
                ImageHelper::resolveRequestImages($request),
                'products'
            );
            $isSecondHand = $data['product_type'] === 'second hand';

            $product = $this->productRepository->findByPhoneModelAndType(
                (int) $data['phone_model_id'],
                $data['product_type']
            );

            if (! $product) {
                $product = $this->productRepository->create([
                    'phone_model_id' => $data['phone_model_id'],
                    'product_type' => $data['product_type'],
                    'image' => $imageFiles,
                    'description' => $data['description'] ?? null,
                ]);
            }

            if ($isSecondHand) {
                $colorOptionId = $data['color_option_id'] ?? null;
                if ($request->filled('new_color_name')) {
                    $colorOptionId = VariantStock::getOrCreateColorOption(
                        $request->input('new_color_name'),
                        $request->input('new_color_value')
                    );
                }

                $purchase = SecondPhonePurchase::create([
                    'user_id' => Auth::id(),
                    'phone_model_id' => $data['phone_model_id'],
                    'imei' => $data['imei'],
                    'ram_option_id' => $data['ram_option_id'],
                    'storage_option_id' => $data['storage_option_id'],
                    'color_option_id' => $colorOptionId,
                    'image' => $imageFiles,
                    'condition_grade' => $data['condition_grade'],
                    'battery_percentage' => $data['battery_percentage'],
                    'buy_price' => $data['buy_price'],
                    'purchase_at' => $data['purchase_at'] ?? now(),
                ]);

                $variantId = VariantStock::findOrCreateVariantId(
                    $product->id,
                    (int) $data['ram_option_id'],
                    (int) $data['storage_option_id'],
                    $colorOptionId
                );

                Device::create([
                    'product_variant_id' => $variantId,
                    'second_purchase_id' => $purchase->id,
                    'imei' => $data['imei'],
                    'warranty_id' => $data['warranty_id'] ?? null,
                    'battery_percentage' => $data['battery_percentage'],
                    'condition_grade' => $data['condition_grade'],
                    'status' => 'available',
                    'purchase_price' => $data['buy_price'],
                    'image' => $imageFiles,
                ]);
            }

            return $this->productRepository->findById($product->id);
        });
    }

    public function update(int|string $id, Request $request): Product
    {
        $product = $this->productRepository->findById($id);
        if (! $product) {
            throw new ModelNotFoundException('Product not found');
        }

        $data = $request->validated();

        return DB::transaction(function () use ($request, $data, $product) {
            return $this->productRepository->update($product, [
                'phone_model_id' => $data['phone_model_id'],
                'product_type' => $data['product_type'],
                'description' => $data['description'] ?? null,
                'image' => ImageHelper::mergeImageUpdates(
                    $product->image,
                    ImageHelper::requestHasImages($request)
                        ? ImageHelper::resolveRequestImages($request)
                        : null,
                    'products'
                ),
            ]);
        });
    }

    public function delete(int|string $id): bool
    {
        $product = $this->productRepository->findById($id);
        if (! $product) {
            return false;
        }

        ImageHelper::deleteImages(
            is_array($product->image) ? $product->image : null,
            'products'
        );

        return $this->productRepository->delete($id);
    }

    public function export(): BinaryFileResponse
    {
        return $this->excelService->exportProducts();
    }

    public function template(): BinaryFileResponse
    {
        return $this->excelService->templateProducts();
    }

    public function import(UploadedFile $file): ExcelImportResult
    {
        return $this->excelService->importProducts($file);
    }
}
