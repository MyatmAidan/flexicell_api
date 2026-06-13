<?php

namespace Database\Seeders;

use App\Models\Phone_model;
use App\Models\Product;
use Illuminate\Database\Seeder;
use RuntimeException;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $modelsByName = Phone_model::all()->keyBy('model_name');

        foreach (PhoneProductCatalog::productRows() as $row) {
            $phoneModel = $modelsByName->get($row['model_name']);
            if ($phoneModel === null) {
                throw new RuntimeException(
                    "ProductSeeder: phone model not found: \"{$row['model_name']}\". Run PhoneModelSeeder first."
                );
            }

            $payload = [
                'phone_model_id' => $phoneModel->id,
                'product_type'   => $row['product_type'],
                'description'    => $row['description'],
                'image'          => $row['image'],
            ];

            Product::updateOrCreate(
                [
                    'phone_model_id' => $phoneModel->id,
                    'product_type'   => $row['product_type'],
                ],
                $payload
            );
        }
    }
}
