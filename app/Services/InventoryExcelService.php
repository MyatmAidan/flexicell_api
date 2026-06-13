<?php

namespace App\Services;

use App\Models\Brands;
use App\Models\Category;
use App\Models\Device;
use App\Models\Phone_model;
use App\Models\Product;
use App\Models\Warranty;
use App\Support\ExcelImportResult;
use App\Support\VariantStock;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;

class InventoryExcelService
{
    public function phoneModelHeadings(): array
    {
        return [
            'id',
            'model_name',
            'brand_name',
            'category_name',
            'processor',
            'battery_capacity',
            'release_year',
            'description',
        ];
    }

    public function productHeadings(): array
    {
        return [
            'id',
            'phone_model_name',
            'product_type',
            'description',
        ];
    }

    public function deviceHeadings(): array
    {
        return [
            'id',
            'phone_model_name',
            'product_type',
            'imei',
            'ram',
            'storage',
            'color',
            'warranty_months',
            'battery_percentage',
            'condition_grade',
            'status',
            'purchase_price',
            'selling_price',
        ];
    }

    public function exportPhoneModels()
    {
        $rows = Phone_model::with(['brand', 'category'])->orderBy('id')->get()->map(fn (Phone_model $m) => [
            $m->id,
            $m->model_name,
            $m->brand?->brand_name,
            $m->category?->category_name,
            $m->processor,
            $m->battery_capacity,
            $m->release_year,
            is_array($m->description) ? json_encode($m->description) : $m->description,
        ]);

        return Excel::download(
            new \App\Exports\ArrayExport($this->phoneModelHeadings(), $rows->all()),
            'phone_models_' . date('Y-m-d_His') . '.xlsx'
        );
    }

    public function templatePhoneModels()
    {
        return Excel::download(
            new \App\Exports\ArrayExport($this->phoneModelHeadings(), []),
            'phone_models_import_template.xlsx'
        );
    }

    public function importPhoneModels(UploadedFile $file): ExcelImportResult
    {
        $result = new ExcelImportResult;
        $rows = $this->readRows($file, $this->phoneModelHeadings());

        foreach ($rows as $index => $row) {
            $line = $index + 2;
            $modelName = trim((string) ($row['model_name'] ?? ''));
            $brandName = trim((string) ($row['brand_name'] ?? ''));
            $categoryName = trim((string) ($row['category_name'] ?? ''));

            if ($modelName === '' && $brandName === '' && $categoryName === '') {
                continue;
            }

            if ($modelName === '' || $brandName === '' || $categoryName === '') {
                $result->addError($line, 'model_name, brand_name, and category_name are required.');
                continue;
            }

            $brand = Brands::where('brand_name', $brandName)->first();
            if (! $brand) {
                $result->addError($line, "Brand \"{$brandName}\" not found.");
                continue;
            }

            $category = Category::where('category_name', $categoryName)->first();
            if (! $category) {
                $result->addError($line, "Category \"{$categoryName}\" not found.");
                continue;
            }

            $data = [
                'model_name'       => $modelName,
                'brand_id'         => $brand->id,
                'category_id'      => $category->id,
                'processor'        => $this->nullableString($row['processor'] ?? null),
                'battery_capacity' => $this->nullableInt($row['battery_capacity'] ?? null),
                'release_year'     => $this->nullableInt($row['release_year'] ?? null),
                'description'      => $this->nullableString($row['description'] ?? null),
            ];

            $id = $this->nullableInt($row['id'] ?? null);
            if ($id) {
                $model = Phone_model::find($id);
                if ($model) {
                    $model->update($data);
                    $result->updated++;
                    continue;
                }
            }

            Phone_model::create($data);
            $result->created++;
        }

        return $result;
    }

    public function exportProducts()
    {
        $rows = Product::with('phoneModel.brand')
            ->orderBy('id')
            ->get()
            ->map(function (Product $p) {
                return [
                    $p->id,
                    $p->phoneModel?->model_name,
                    $p->product_type,
                    $p->description,
                ];
            });

        return Excel::download(
            new \App\Exports\ArrayExport($this->productHeadings(), $rows->all()),
            'products_' . date('Y-m-d_His') . '.xlsx'
        );
    }

    public function templateProducts()
    {
        return Excel::download(
            new \App\Exports\ArrayExport($this->productHeadings(), []),
            'products_import_template.xlsx'
        );
    }

    public function importProducts(UploadedFile $file): ExcelImportResult
    {
        $result = new ExcelImportResult;
        $rows = $this->readRows($file, $this->productHeadings());

        foreach ($rows as $index => $row) {
            $line = $index + 2;
            $modelName = trim((string) ($row['phone_model_name'] ?? ''));
            $productType = strtolower(trim((string) ($row['product_type'] ?? '')));

            if ($modelName === '' && $productType === '') {
                continue;
            }

            if ($modelName === '' || $productType === '') {
                $result->addError($line, 'phone_model_name and product_type are required.');
                continue;
            }

            if (! in_array($productType, ['new', 'second hand'], true)) {
                $result->addError($line, 'product_type must be "new" or "second hand".');
                continue;
            }

            $phoneModel = Phone_model::where('model_name', $modelName)->first();
            if (! $phoneModel) {
                $result->addError($line, "Phone model \"{$modelName}\" not found.");
                continue;
            }

            $data = [
                'phone_model_id' => $phoneModel->id,
                'product_type'   => $productType,
                'description'    => $this->nullableString($row['description'] ?? null),
            ];

            $id = $this->nullableInt($row['id'] ?? null);
            if ($id) {
                $product = Product::find($id);
                if ($product) {
                    $product->update($data);
                    $result->updated++;
                    continue;
                }
            }

            $existing = Product::where('phone_model_id', $phoneModel->id)
                ->where('product_type', $productType)
                ->first();

            if ($existing) {
                $existing->update(['description' => $data['description'] ?? $existing->description]);
                $result->updated++;
                continue;
            }

            Product::create($data);
            $result->created++;
        }

        return $result;
    }

    public function exportDevices()
    {
        $rows = Device::with([
            'productVariant.product.phoneModel',
            'productVariant.ramOption',
            'productVariant.storageOption',
            'productVariant.colorOption',
            'warranty',
        ])->orderBy('id')->get()->map(function (Device $d) {
            $product = $d->productVariant?->product;
            $pv = $d->productVariant;

            return [
                $d->id,
                $product?->phoneModel?->model_name,
                $product?->product_type,
                $d->imei,
                $pv?->ramOption?->value,
                $pv?->storageOption?->value,
                $pv?->colorOption?->name ?? $pv?->colorOption?->value,
                $d->warranty?->warranty_month,
                $d->battery_percentage,
                $d->condition_grade,
                $d->status,
                $d->purchase_price,
                $d->selling_price,
            ];
        });

        return Excel::download(
            new \App\Exports\ArrayExport($this->deviceHeadings(), $rows->all()),
            'devices_' . date('Y-m-d_His') . '.xlsx'
        );
    }

    public function templateDevices()
    {
        return Excel::download(
            new \App\Exports\ArrayExport($this->deviceHeadings(), []),
            'devices_import_template.xlsx'
        );
    }

    public function importDevices(UploadedFile $file): ExcelImportResult
    {
        $result = new ExcelImportResult;
        $rows = $this->readRows($file, $this->deviceHeadings());
        $syncedProductIds = [];

        foreach ($rows as $index => $row) {
            $line = $index + 2;
            $imei = trim((string) ($row['imei'] ?? ''));

            if ($imei === '' && trim((string) ($row['phone_model_name'] ?? '')) === '') {
                continue;
            }

            if ($imei === '') {
                $result->addError($line, 'imei is required.');
                continue;
            }

            if (Device::where('imei', $imei)->exists()) {
                $result->skipped++;
                continue;
            }

            $modelName = trim((string) ($row['phone_model_name'] ?? ''));
            $productType = strtolower(trim((string) ($row['product_type'] ?? '')));
            $ram = trim((string) ($row['ram'] ?? ''));
            $storage = trim((string) ($row['storage'] ?? ''));
            $color = trim((string) ($row['color'] ?? ''));

            if ($modelName === '' || $productType === '') {
                $result->addError($line, 'phone_model_name and product_type are required.');
                continue;
            }

            if ($ram === '' || $storage === '' || $color === '') {
                $result->addError($line, 'ram, storage, and color are required.');
                continue;
            }

            $phoneModel = Phone_model::where('model_name', $modelName)->first();
            if (! $phoneModel) {
                $result->addError($line, "Phone model \"{$modelName}\" not found.");
                continue;
            }

            $product = Product::where('phone_model_id', $phoneModel->id)
                ->where('product_type', $productType)
                ->first();

            if (! $product) {
                $result->addError($line, "Product \"{$modelName}\" ({$productType}) not found. Import products first.");
                continue;
            }

            $battery = $this->nullableInt($row['battery_percentage'] ?? null);
            $condition = trim((string) ($row['condition_grade'] ?? ''));

            if ($battery === null || $condition === '') {
                $result->addError($line, 'battery_percentage and condition_grade are required.');
                continue;
            }

            try {
                DB::beginTransaction();

                $ramId = VariantStock::upsertOption('ram_options', $ram);
                $storageId = VariantStock::upsertOption('storage_options', $storage);
                $colorId = VariantStock::getOrCreateColorOption($color, $color);

                if (! $ramId || ! $storageId) {
                    throw new \RuntimeException('Invalid RAM or storage value.');
                }

                $variantId = VariantStock::findOrCreateVariantId(
                    (int) $product->id,
                    $ramId,
                    $storageId,
                    $colorId
                );

                $warrantyId = null;
                $warrantyMonths = $this->nullableInt($row['warranty_months'] ?? null);
                if ($warrantyMonths !== null) {
                    $warrantyId = Warranty::where('warranty_month', $warrantyMonths)->value('id');
                }

                $status = strtolower(trim((string) ($row['status'] ?? 'available')));
                if (! in_array($status, ['available', 'sold', 'reserved', 'defective'], true)) {
                    $status = 'available';
                }

                Device::create([
                    'product_variant_id' => $variantId,
                    'imei'               => $imei,
                    'warranty_id'        => $warrantyId,
                    'battery_percentage' => $battery,
                    'condition_grade'    => $condition,
                    'status'             => $status,
                    'purchase_price'     => $this->nullableFloat($row['purchase_price'] ?? null),
                    'selling_price'      => $this->nullableFloat($row['selling_price'] ?? null),
                ]);

                DB::commit();
                $syncedProductIds[$product->id] = true;
                $result->created++;
            } catch (\Throwable $e) {
                DB::rollBack();
                $result->addError($line, $e->getMessage());
            }
        }

        foreach (array_keys($syncedProductIds) as $productId) {
            VariantStock::syncProductVariantStock((int) $productId);
        }

        return $result;
    }

    /**
     * @param  array<int, string>  $expectedHeadings
     * @return array<int, array<string, mixed>>
     */
    private function readRows(UploadedFile $file, array $expectedHeadings): array
    {
        $sheets = Excel::toArray([], $file);
        $sheet = $sheets[0] ?? [];

        if (count($sheet) < 1) {
            return [];
        }

        $headerRow = array_map(fn ($h) => strtolower(trim((string) $h)), $sheet[0]);
        $normalized = [];
        foreach ($expectedHeadings as $heading) {
            $normalized[$heading] = array_search($heading, $headerRow, true);
        }

        $rows = [];
        for ($i = 1; $i < count($sheet); $i++) {
            $line = $sheet[$i];
            $assoc = [];
            foreach ($expectedHeadings as $heading) {
                $col = $normalized[$heading];
                $assoc[$heading] = $col !== false ? ($line[$col] ?? null) : null;
            }
            $rows[] = $assoc;
        }

        return $rows;
    }

    private function nullableString(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return trim((string) $value);
    }

    private function nullableInt(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (int) $value;
    }

    private function nullableFloat(mixed $value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (float) $value;
    }
}
