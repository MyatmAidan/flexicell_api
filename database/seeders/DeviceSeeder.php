<?php

namespace Database\Seeders;

use App\Models\Device;
use App\Models\Product;
use App\Models\Warranty;
use App\Support\VariantStock;
use Illuminate\Database\Seeder;
use RuntimeException;

class DeviceSeeder extends Seeder
{
    private int $imeiSerial = 352_000_000_000_001;

    public function run(): void
    {
        $warrantiesByMonth = Warranty::query()
            ->get()
            ->keyBy(fn (Warranty $w) => (int) $w->warranty_month);

        foreach (PhoneProductCatalog::deviceLines() as $line) {
            $productId = $this->resolveProductId($line['model_name'], $line['product_type']);
            $warranty  = $warrantiesByMonth->get($line['warranty_month']);

            $ramId     = VariantStock::upsertOption('ram_options', $line['ram']);
            $storageId = VariantStock::upsertOption('storage_options', $line['storage']);
            $colorId   = VariantStock::upsertOption('color_options', $line['color']);

            $variantId = VariantStock::findOrCreateVariantId(
                $productId,
                $ramId,
                $storageId,
                $colorId
            );

            for ($i = 0; $i < $line['quantity']; $i++) {
                $deviceIndex = $this->imeiSerial - 352_000_000_000_001;
                if ($line['second_hand']) {
                    $battery = 86 + ($deviceIndex % 9);
                    $grade   = $deviceIndex % 2 === 0 ? 'A' : 'B';
                } else {
                    $battery = 100;
                    $grade   = 'A';
                }

                Device::updateOrCreate(
                    ['imei' => $this->nextImei()],
                    [
                        'product_variant_id'   => $variantId,
                        'warranty_id'          => $warranty?->id,
                        'battery_percentage'   => $battery,
                        'condition_grade'      => $grade,
                        'status'               => 'available',
                        'purchase_price'       => $line['purchase_price'],
                        'selling_price'        => $line['selling_price'],
                    ]
                );
            }
        }

        foreach (Product::pluck('id') as $pid) {
            VariantStock::syncProductVariantStock((int) $pid);
        }
    }

    private function nextImei(): string
    {
        $s = (string) $this->imeiSerial;
        $this->imeiSerial++;

        return $s;
    }

    private function resolveProductId(string $modelName, string $productType): int
    {
        $product = Product::query()
            ->where('product_type', $productType)
            ->whereHas('phoneModel', fn ($q) => $q->where('model_name', $modelName))
            ->first();

        if ($product === null) {
            throw new RuntimeException(
                "DeviceSeeder: no product for model \"{$modelName}\" (type \"{$productType}\"). Run PhoneModelSeeder and ProductSeeder first."
            );
        }

        return (int) $product->id;
    }
}
