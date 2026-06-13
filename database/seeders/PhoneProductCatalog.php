<?php

namespace Database\Seeders;

use App\Models\Brands;
use App\Models\Category;
use App\Models\Phone_model;

/**
 * Phones + tablets from Anycall pricelist — stock, selling prices, purchase ~94%.
 *
 * @see https://anycallmobilemm.com/pricelist/ (22.5.2026)
 */
final class PhoneProductCatalog
{
    /**
     * @return list<array{brand: string, category: string, model: string, ram: string, storage: string, colors: list<string>, price: int, warranty_months: int}>
     */
    public static function variantDefinitions(): array
    {
        return array_merge(
            self::apple(),
            self::google(),
            self::samsung(),
            self::huawei(),
            self::vivo(),
            self::oppo(),
            self::honor(),
            self::xiaomi(),
            self::tecno(),
            self::infinix(),
            self::itel(),
            self::nubia(),
            self::meizu(),
            self::poco(),
            self::realme(),
        );
    }

    public static function seedPhoneModelsWithResolution(): void
    {
        $smartphone = Category::where('category_name', 'Smartphone')->first();
        $tablet     = Category::where('category_name', 'Tablet')->first();
        if ($smartphone === null || $tablet === null) {
            throw new \RuntimeException('PhoneProductCatalog: run CategorySeeder first.');
        }

        $brandIds = Brands::pluck('id', 'brand_name');
        $grouped  = collect(self::variantDefinitions())->groupBy(
            fn (array $v) => $v['brand'] . '|' . $v['model']
        );

        foreach ($grouped as $items) {
            $first    = $items->first();
            $brandId  = $brandIds[$first['brand']] ?? null;
            if ($brandId === null) {
                throw new \RuntimeException("PhoneProductCatalog: missing brand {$first['brand']}");
            }

            $categoryId = $first['category'] === 'Tablet'
                ? (int) $tablet->id
                : (int) $smartphone->id;

            $colorMap = [];
            foreach ($items as $item) {
                foreach ($item['colors'] as $colorName) {
                    $colorMap[$colorName] = self::colorHex($colorName);
                }
            }

            $availableColor = [];
            foreach ($colorMap as $name => $hex) {
                $availableColor[] = ['name' => $name, 'value' => $hex];
            }

            Phone_model::updateOrCreate(
                ['model_name' => $first['model']],
                [
                    'brand_id'         => $brandId,
                    'category_id'      => $categoryId,
                    'processor'        => self::defaultProcessor($first['brand'], $first['category']),
                    'battery_capacity' => $first['category'] === 'Tablet' ? 8000 : 5000,
                    'release_year'     => 2025,
                    'description'      => null,
                    'available_color'  => $availableColor ?: null,
                    'image'            => null,
                ]
            );
        }
    }

    /**
     * @return list<array{model_name: string, product_type: string, description: string, image: null}>
     */
    public static function productRows(): array
    {
        $models = collect(self::variantDefinitions())
            ->unique(fn (array $v) => $v['model'])
            ->values();

        return $models->map(fn (array $v) => [
            'model_name'   => $v['model'],
            'product_type' => 'new',
            'description'  => 'Anycall pricelist stock — ' . $v['model'],
            'image'        => null,
        ])->all();
    }

    /**
     * @return list<array{model_name: string, product_type: string, ram: string, storage: string, color: string, purchase_price: int, selling_price: int, warranty_month: int, quantity: int, second_hand: bool}>
     */
    public static function deviceLines(): array
    {
        $lines = [];
        foreach (self::variantDefinitions() as $v) {
            foreach ($v['colors'] as $color) {
                $selling = $v['price'];
                $lines[] = [
                    'model_name'      => $v['model'],
                    'product_type'    => 'new',
                    'ram'             => $v['ram'],
                    'storage'         => $v['storage'],
                    'color'           => $color,
                    'purchase_price'  => (int) round($selling * 0.94),
                    'selling_price'   => $selling,
                    'warranty_month'  => $v['warranty_months'],
                    'quantity'        => 1,
                    'second_hand'     => false,
                ];
            }
        }

        return $lines;
    }

    /** @return list<array{brand: string, category: string, model: string, ram: string, storage: string, colors: list<string>, price: int, warranty_months: int}> */
    private static function apple(): array
    {
        $w24 = 24;
        $w12 = 12;

        return [
            self::e('Apple', 'Smartphone', 'iPhone 17 Pro Max', '8GB', '1TB', ['Cosmic Orange'], 8_880_000, $w24),
            self::e('Apple', 'Smartphone', 'iPhone 17 Pro Max', '8GB', '512GB', ['Silver', 'Cosmic Orange', 'Deep Blue'], 7_920_000, $w24),
            self::e('Apple', 'Smartphone', 'iPhone 17 Pro Max', '8GB', '256GB', ['Silver', 'Cosmic Orange', 'Deep Blue'], 6_970_000, $w24),
            self::e('Apple', 'Smartphone', 'iPhone 17 Pro', '8GB', '512GB', ['Cosmic Orange'], 7_450_000, $w24),
            self::e('Apple', 'Smartphone', 'iPhone 17 Pro', '8GB', '256GB', ['Cosmic Orange', 'Silver'], 6_490_000, $w24),
            self::e('Apple', 'Smartphone', 'iPhone Air', '8GB', '256GB', ['Space Black', 'Sky Blue'], 4_940_000, $w24),
            self::e('Apple', 'Smartphone', 'iPhone 17', '8GB', '256GB', ['White', 'Blue', 'Lavender', 'Sage', 'Black'], 4_830_000, $w24),
            self::e('Apple', 'Smartphone', 'iPhone 17e', '8GB', '256GB', ['Black'], 3_720_000, $w24),
            self::e('Apple', 'Smartphone', 'iPhone 16', '8GB', '128GB', ['Ultramarine', 'Black', 'White', 'Teal', 'Pink'], 4_060_000, $w12),
            self::e('Apple', 'Smartphone', 'iPhone 15', '8GB', '128GB', ['Pink', 'Black'], 3_660_000, $w12),
            self::e('Apple', 'Tablet', 'iPad Pro 13" (M5)', '8GB', '256GB', ['Space Black'], 5_780_000, $w12),
            self::e('Apple', 'Tablet', 'iPad Pro 11" (M5)', '8GB', '256GB', ['Space Black'], 4_500_000, $w12),
            self::e('Apple', 'Tablet', 'iPad Air 13" (M4)', '8GB', '128GB', ['Space Gray', 'Starlight'], 3_780_000, $w12),
            self::e('Apple', 'Tablet', 'iPad Air 11" (M4)', '8GB', '128GB', ['Space Gray', 'Starlight', 'Blue'], 2_880_000, $w12),
            self::e('Apple', 'Tablet', 'iPad Air 13" (M3)', '8GB', '128GB', ['Space Gray'], 3_360_000, $w12),
            self::e('Apple', 'Tablet', 'iPad 11', '8GB', '128GB', ['Silver', 'Blue', 'Pink'], 1_750_000, $w12),
        ];
    }

    private static function google(): array
    {
        return [
            self::e('Google', 'Smartphone', 'Pixel 10 Pro', '16GB', '128GB', ['Moonstone'], 4_760_000),
        ];
    }

    private static function samsung(): array
    {
        return array_merge(
            [
                self::e('Samsung', 'Smartphone', 'Galaxy Z Fold 7', '12GB', '512GB', ['Jet Black', 'Silver Shadow', 'Blue Shadow', 'Mint'], 8_500_000),
                self::e('Samsung', 'Smartphone', 'Galaxy Z Flip 7', '12GB', '512GB', ['Jet Black', 'Blue Shadow', 'Mint'], 5_485_000),
                self::e('Samsung', 'Smartphone', 'Galaxy Z Flip 7 FE', '8GB', '128GB', ['Black', 'White'], 4_099_000),
                self::e('Samsung', 'Smartphone', 'Galaxy S26 Ultra', '16GB', '1TB', ['Violet', 'White'], 8_501_000),
                self::e('Samsung', 'Smartphone', 'Galaxy S26 Ultra', '12GB', '512GB', ['Black', 'White', 'Sky Blue', 'Violet', 'Pink Gold'], 6_504_000),
                self::e('Samsung', 'Smartphone', 'Galaxy S26 Ultra', '12GB', '256GB', ['Black', 'White', 'Violet', 'Sky Blue'], 5_912_000),
                self::e('Samsung', 'Smartphone', 'Galaxy S26 Plus', '12GB', '512GB', ['Black', 'White', 'Sky Blue', 'Violet'], 5_679_000),
                self::e('Samsung', 'Smartphone', 'Galaxy S26', '12GB', '512GB', ['Black', 'White', 'Sky Blue', 'Violet'], 4_890_000),
                self::e('Samsung', 'Smartphone', 'Galaxy S25 FE', '8GB', '128GB', ['Jet Black', 'Navy'], 2_665_000),
                self::e('Samsung', 'Smartphone', 'Galaxy A57', '12GB', '256GB', ['Navy', 'Icy Blue', 'Lilac'], 2_696_000),
                self::e('Samsung', 'Smartphone', 'Galaxy A37', '8GB', '256GB', ['Charcoal', 'White', 'Lavender'], 2_159_000),
                self::e('Samsung', 'Smartphone', 'Galaxy A37', '8GB', '128GB', ['Charcoal', 'White', 'Lavender'], 1_928_000),
                self::e('Samsung', 'Smartphone', 'Galaxy A26', '8GB', '256GB', ['Mint'], 1_244_000),
                self::e('Samsung', 'Smartphone', 'Galaxy A17', '8GB', '256GB', ['Black'], 1_153_000),
                self::e('Samsung', 'Smartphone', 'Galaxy A17', '8GB', '128GB', ['Black', 'Blue'], 1_015_000),
                self::e('Samsung', 'Smartphone', 'Galaxy A17 4G', '8GB', '256GB', ['Black', 'Gray', 'Blue'], 1_003_000),
                self::e('Samsung', 'Smartphone', 'Galaxy A17 4G', '8GB', '128GB', ['Black', 'Gray', 'Blue'], 871_000),
                self::e('Samsung', 'Smartphone', 'Galaxy A17 4G', '4GB', '128GB', ['Blue', 'Black', 'Gray'], 738_000),
                self::e('Samsung', 'Smartphone', 'Galaxy A07 5G', '4GB', '128GB', ['Black', 'Green', 'Violet'], 790_000),
                self::e('Samsung', 'Smartphone', 'Galaxy A07', '6GB', '128GB', ['Black', 'Green', 'Violet'], 588_000),
                self::e('Samsung', 'Smartphone', 'Galaxy A07', '4GB', '128GB', ['Green', 'Violet', 'Black'], 519_000),
                self::e('Samsung', 'Smartphone', 'Galaxy A07', '4GB', '64GB', ['Green', 'Black', 'Violet'], 432_000),
                self::e('Samsung', 'Smartphone', 'Galaxy A06', '4GB', '64GB', ['Black', 'Blue', 'Green'], 377_000),
            ],
            [
                self::e('Samsung', 'Tablet', 'Galaxy Tab S11 Ultra', '12GB', '256GB', ['Gray', 'Silver'], 5_355_000),
                self::e('Samsung', 'Tablet', 'Galaxy Tab S11 5G', '12GB', '256GB', ['Gray', 'Silver'], 4_195_000),
                self::e('Samsung', 'Tablet', 'Galaxy Tab S11', '12GB', '256GB', ['Gray', 'Silver'], 4_015_000),
                self::e('Samsung', 'Tablet', 'Galaxy Tab S10 FE Plus', '8GB', '128GB', ['Silver'], 2_901_000),
                self::e('Samsung', 'Tablet', 'Galaxy Tab S10 FE', '8GB', '128GB', ['Gray', 'Blue'], 2_228_000),
                self::e('Samsung', 'Tablet', 'Galaxy Tab S10 Lite 5G', '6GB', '128GB', ['Coral Red'], 1_908_000),
                self::e('Samsung', 'Tablet', 'Galaxy Tab S10 Lite', '6GB', '128GB', ['Gray', 'Coral Red'], 1_556_000),
                self::e('Samsung', 'Tablet', 'Galaxy Tab A11 Plus', '6GB', '128GB', ['Gray'], 1_162_000),
                self::e('Samsung', 'Tablet', 'Galaxy Tab A11', '8GB', '128GB', ['Gray'], 1_163_000),
                self::e('Samsung', 'Tablet', 'Galaxy Tab A11', '4GB', '64GB', ['Gray', 'Silver'], 958_000),
            ]
        );
    }

    private static function huawei(): array
    {
        return array_merge(
            [
                self::e('Huawei', 'Smartphone', 'HUAWEI Mate X7', '16GB', '512GB', ['Black', 'Red'], 6_499_000),
                self::e('Huawei', 'Smartphone', 'HUAWEI Pura 80 Ultra', '16GB', '512GB', ['Black', 'Gold'], 5_199_000),
                self::e('Huawei', 'Smartphone', 'HUAWEI Pura 80', '12GB', '256GB', ['Black', 'White', 'Gold'], 2_599_000),
                self::e('Huawei', 'Smartphone', 'HUAWEI Nova 14', '12GB', '256GB', ['Black', 'Crystal Blue'], 1_499_000),
                self::e('Huawei', 'Smartphone', 'HUAWEI Nova 14i', '8GB', '256GB', ['Black', 'Blue'], 959_000),
                self::e('Huawei', 'Smartphone', 'HUAWEI Nova Y73', '8GB', '256GB', ['Black', 'Blue'], 769_000),
                self::e('Huawei', 'Smartphone', 'HUAWEI Nova Y63', '6GB', '128GB', ['Black', 'Silver'], 649_000),
            ],
            [
                self::e('Huawei', 'Tablet', 'HUAWEI MatePad 11.5"S', '12GB', '256GB', ['Space Gray'], 1_859_000),
                self::e('Huawei', 'Tablet', 'HUAWEI MatePad 11.5"', '8GB', '256GB', ['Space Gray'], 1_579_000),
                self::e('Huawei', 'Tablet', 'HUAWEI MatePad 11.5"', '8GB', '128GB', ['Space Gray'], 1_269_000),
                self::e('Huawei', 'Tablet', 'HUAWEI MatePad 11.5"', '6GB', '128GB', ['Space Gray'], 1_129_000),
                self::e('Huawei', 'Tablet', 'HUAWEI MatePad SE 11"', '8GB', '128GB', ['Gray'], 1_099_000),
                self::e('Huawei', 'Tablet', 'HUAWEI MatePad SE 11"', '4GB', '128GB', ['Gray'], 829_000),
            ]
        );
    }

    private static function vivo(): array
    {
        return [
            self::e('Vivo', 'Smartphone', 'Vivo X300 Pro', '16GB', '512GB', ['Black', 'Brown'], 5_299_800),
            self::e('Vivo', 'Smartphone', 'Vivo V60', '12GB', '256GB', ['Gray', 'Purple'], 2_499_800),
            self::e('Vivo', 'Smartphone', 'Vivo Y31D', '8GB', '256GB', ['Grey', 'White'], 1_599_800),
            self::e('Vivo', 'Smartphone', 'Vivo Y31D', '6GB', '256GB', ['Grey', 'White'], 1_399_800),
            self::e('Vivo', 'Smartphone', 'Vivo Y21D', '6GB', '128GB', ['Black', 'Purple'], 1_099_800),
            self::e('Vivo', 'Smartphone', 'Vivo Y21D', '4GB', '128GB', ['Purple', 'Black'], 899_800),
            self::e('Vivo', 'Smartphone', 'Vivo Y19S', '4GB', '128GB', ['Black', 'Blue'], 729_800),
            self::e('Vivo', 'Smartphone', 'Vivo Y05', '4GB', '128GB', ['Black', 'Platinum'], 749_800),
            self::e('Vivo', 'Smartphone', 'Vivo Y05', '4GB', '64GB', ['Black', 'Platinum'], 629_800),
            self::e('Vivo', 'Smartphone', 'Vivo Y04', '4GB', '128GB', ['Gold', 'Green'], 619_800),
        ];
    }

    private static function oppo(): array
    {
        return array_merge(
            [
                self::e('OPPO', 'Smartphone', 'OPPO Reno15 Pro Max', '12GB', '512GB', ['Brown', 'Gold'], 3_799_900),
                self::e('OPPO', 'Smartphone', 'OPPO Reno15', '12GB', '256GB', ['Aurora White', 'Twilight Blue'], 2_799_900),
                self::e('OPPO', 'Smartphone', 'OPPO Reno15F', '8GB', '256GB', ['Aurora Blue', 'Twilight Blue'], 1_999_900),
                self::e('OPPO', 'Smartphone', 'OPPO A6', '8GB', '256GB', ['Gold', 'Blue'], 1_499_900),
                self::e('OPPO', 'Smartphone', 'OPPO A6', '8GB', '128GB', ['Blue', 'Gold'], 1_299_900),
                self::e('OPPO', 'Smartphone', 'OPPO A6X', '6GB', '128GB', ['Blue', 'Purple'], 999_900),
                self::e('OPPO', 'Smartphone', 'OPPO A6X', '4GB', '128GB', ['Blue', 'Purple'], 799_900),
                self::e('OPPO', 'Smartphone', 'OPPO A6X', '4GB', '64GB', ['Blue', 'Purple'], 599_900),
                self::e('OPPO', 'Smartphone', 'OPPO A5 Pro', '8GB', '256GB', ['Brown'], 999_900),
                self::e('OPPO', 'Smartphone', 'OPPO A5', '6GB', '128GB', ['Green', 'White'], 849_900),
                self::e('OPPO', 'Smartphone', 'OPPO A5X', '4GB', '128GB', ['Blue'], 629_900),
            ],
            [
                self::e('OPPO', 'Tablet', 'OPPO Pad SE 11"', '4GB', '128GB', ['Silver'], 1_199_900),
            ]
        );
    }

    private static function honor(): array
    {
        return [
            self::e('Honor', 'Smartphone', 'Honor X9D', '12GB', '256GB', ['Black', 'Gold', 'Brown'], 1_669_000),
            self::e('Honor', 'Smartphone', 'Honor X9D', '8GB', '256GB', ['Black', 'Gold', 'Brown'], 1_489_000),
            self::e('Honor', 'Smartphone', 'Honor X7D', '8GB', '512GB', ['Velvet Black', 'Ocean Cyan', 'Desert Gold'], 979_900),
            self::e('Honor', 'Smartphone', 'Honor X7D', '8GB', '256GB', ['Velvet Black', 'Ocean Cyan', 'Desert Gold'], 899_900),
            self::e('Honor', 'Smartphone', 'Honor X6C', '6GB', '128GB', ['Black', 'Cyan', 'White'], 629_900),
            self::e('Honor', 'Smartphone', 'Honor X5C Plus', '4GB', '128GB', ['Black', 'Cyan'], 569_900),
            self::e('Honor', 'Smartphone', 'Honor X5C', '4GB', '64GB', ['Black', 'Cyan'], 499_900),
        ];
    }

    private static function xiaomi(): array
    {
        return array_merge(
            [
                self::e('Xiaomi', 'Smartphone', 'Xiaomi 17', '12GB', '512GB', ['Blue', 'Green', 'Pink', 'Black'], 3_999_000),
                self::e('Xiaomi', 'Smartphone', 'Redmi Note 15 Pro Plus', '12GB', '512GB', ['Black', 'Brown'], 2_099_000),
                self::e('Xiaomi', 'Smartphone', 'Redmi Note 15 Pro', '8GB', '256GB', ['Black', 'Titanium'], 1_499_000),
                self::e('Xiaomi', 'Smartphone', 'Redmi Note 15 Pro 4G', '8GB', '256GB', ['Black', 'Titanium', 'Blue'], 1_299_000),
                self::e('Xiaomi', 'Smartphone', 'Redmi Note 15', '8GB', '256GB', ['Black', 'Purple', 'Blue'], 1_049_000),
                self::e('Xiaomi', 'Smartphone', 'Redmi Note 15', '6GB', '128GB', ['Black', 'Blue', 'Purple'], 929_000),
                self::e('Xiaomi', 'Smartphone', 'Redmi Note 14 Pro Plus', '12GB', '512GB', ['Black'], 1_799_000),
                self::e('Xiaomi', 'Smartphone', 'Redmi 15', '8GB', '256GB', ['Black', 'Gray', 'Purple'], 819_000),
                self::e('Xiaomi', 'Smartphone', 'Redmi 15', '8GB', '128GB', ['Black'], 749_000),
                self::e('Xiaomi', 'Smartphone', 'Redmi 15C', '8GB', '256GB', ['Black', 'Blue', 'Green'], 689_000),
                self::e('Xiaomi', 'Smartphone', 'Redmi 15C', '6GB', '128GB', ['Black', 'Blue', 'Green', 'Orange'], 629_000),
                self::e('Xiaomi', 'Smartphone', 'Redmi 15C', '4GB', '128GB', ['Black'], 599_000),
                self::e('Xiaomi', 'Smartphone', 'Redmi A7 Pro', '4GB', '128GB', ['Black', 'Blue', 'Green', 'Orange'], 579_000),
                self::e('Xiaomi', 'Smartphone', 'Redmi A7 Pro', '4GB', '64GB', ['Black', 'Blue', 'Green'], 529_000),
                self::e('Xiaomi', 'Smartphone', 'Redmi A5', '4GB', '128GB', ['Green', 'Blue', 'Sandy Gold', 'Black'], 529_000),
                self::e('Xiaomi', 'Smartphone', 'Redmi K80 Ultra', '12GB', '256GB', ['Blue', 'White'], 1_599_000),
            ],
            [
                self::e('Xiaomi', 'Tablet', 'Xiaomi Pad 8 Pro', '8GB', '256GB', ['Gray', 'Green'], 2_549_000),
                self::e('Xiaomi', 'Tablet', 'Xiaomi Pad 8 Pro', '8GB', '128GB', ['Gray', 'Green'], 2_449_000),
                self::e('Xiaomi', 'Tablet', 'Xiaomi Pad 8', '8GB', '256GB', ['Gray', 'Green'], 1_949_000),
                self::e('Xiaomi', 'Tablet', 'Xiaomi Pad 8', '8GB', '128GB', ['Gray', 'Green'], 1_749_000),
                self::e('Xiaomi', 'Tablet', 'Xiaomi Pad 7 Pro', '12GB', '512GB', ['Gray'], 2_349_000),
                self::e('Xiaomi', 'Tablet', 'Redmi Pad 2 Pro', '8GB', '256GB', ['Gray', 'Silver', 'Lavender'], 1_299_000),
                self::e('Xiaomi', 'Tablet', 'Redmi Pad 2', '8GB', '256GB', ['Lavender Purple'], 949_000),
            ]
        );
    }

    private static function tecno(): array
    {
        return array_merge(
            [
                self::e('Tecno', 'Smartphone', 'Tecno Phantom V Flip 2', '8GB', '256GB', ['Grey', 'Green'], 1_899_000),
                self::e('Tecno', 'Smartphone', 'Tecno Camon 40 Pro 5G', '12GB', '256GB', ['Black', 'Titanium'], 1_299_900),
                self::e('Tecno', 'Smartphone', 'Tecno Camon 40 Pro 5G', '8GB', '256GB', ['Black', 'White'], 1_149_900),
                self::e('Tecno', 'Smartphone', 'Tecno Camon 40 Pro', '8GB', '256GB', ['Green', 'Black', 'White'], 999_900),
                self::e('Tecno', 'Smartphone', 'Tecno Camon 40', '8GB', '256GB', ['Green'], 899_900),
                self::e('Tecno', 'Smartphone', 'Tecno Pova Curve 5G', '8GB', '256GB', ['Black', 'Silver', 'Cyan'], 1_099_900),
                self::e('Tecno', 'Smartphone', 'Tecno Pova Slim', '8GB', '256GB', ['Black', 'White'], 1_299_900),
                self::e('Tecno', 'Smartphone', 'Tecno Pova 7 Ultra', '12GB', '256GB', ['Black', 'White'], 1_729_900),
                self::e('Tecno', 'Smartphone', 'Tecno Pova 7', '8GB', '256GB', ['Silver', 'Green', 'Pink'], 1_099_900),
                self::e('Tecno', 'Smartphone', 'Tecno Spark 40 Pro Plus', '8GB', '256GB', ['White', 'Titanium', 'Green'], 849_900),
                self::e('Tecno', 'Smartphone', 'Tecno Spark 40 Pro Plus', '8GB', '128GB', ['Black', 'White', 'Titanium', 'Green'], 799_900),
                self::e('Tecno', 'Smartphone', 'Tecno Spark 40C', '8GB', '256GB', ['Black', 'White', 'Grey', 'Blue'], 669_900),
                self::e('Tecno', 'Smartphone', 'Tecno Spark 40C', '4GB', '128GB', ['Black', 'Blue', 'White', 'Grey'], 569_900),
                self::e('Tecno', 'Smartphone', 'Tecno Spark Go 3', '4GB', '128GB', ['Black', 'Grey', 'Blue', 'Purple'], 569_900),
                self::e('Tecno', 'Smartphone', 'Tecno Spark Go 3', '4GB', '64GB', ['Black', 'Purple', 'Blue', 'Grey'], 519_900),
            ],
            [
                self::e('Tecno', 'Tablet', 'Tecno MegaPad Pro 12"', '8GB', '256GB', ['Grey', 'Purple'], 1_199_900),
                self::e('Tecno', 'Tablet', 'Tecno MegaPad Pro 12"', '8GB', '128GB', ['Grey', 'Purple'], 1_129_900),
                self::e('Tecno', 'Tablet', 'Tecno MegaPad 10', '4GB', '256GB', ['Grey'], 699_900),
            ]
        );
    }

    private static function infinix(): array
    {
        return array_merge(
            [
                self::e('Infinix', 'Smartphone', 'Infinix GT 50 Pro', '12GB', '256GB', ['Black', 'Silver Glacier', 'Red Blaze'], 2_199_900),
                self::e('Infinix', 'Smartphone', 'Infinix Note 60 Pro Edition', '12GB', '256GB', ['Black'], 1_749_900),
                self::e('Infinix', 'Smartphone', 'Infinix Note 60 Pro', '12GB', '256GB', ['Titanium', 'Blue', 'Brown', 'Orange', 'Silver'], 1_699_900),
                self::e('Infinix', 'Smartphone', 'Infinix Note 60', '8GB', '256GB', ['Black', 'Titanium', 'Blue', 'Brown', 'Gold'], 1_399_900),
                self::e('Infinix', 'Smartphone', 'Infinix Note Edge', '8GB', '256GB', ['Black', 'Blue', 'Titanium', 'Green', 'Orange'], 1_199_900),
                self::e('Infinix', 'Smartphone', 'Infinix Hot 60i', '8GB', '256GB', ['Silver', 'Blue'], 669_900),
                self::e('Infinix', 'Smartphone', 'Infinix Hot 60i', '6GB', '128GB', ['Black', 'Silver'], 599_900),
                self::e('Infinix', 'Smartphone', 'Infinix Hot 60i', '4GB', '128GB', ['Black', 'Silver', 'Blue'], 579_900),
                self::e('Infinix', 'Smartphone', 'Infinix Smart 20', '4GB', '128GB', ['Black', 'Titanium', 'Blue', 'Orange'], 569_900),
                self::e('Infinix', 'Smartphone', 'Infinix Smart 20', '4GB', '64GB', ['Black', 'Titanium', 'Blue', 'Orange'], 519_900),
                self::e('Infinix', 'Smartphone', 'Infinix Smart 10', '4GB', '256GB', ['Silver', 'Blue'], 569_900),
                self::e('Infinix', 'Smartphone', 'Infinix Smart 10', '4GB', '128GB', ['Black'], 519_900),
            ],
            [
                self::e('Infinix', 'Tablet', 'Infinix XPAD 30E', '8GB', '256GB', ['Purple', 'Green', 'Blue'], 1_149_900),
                self::e('Infinix', 'Tablet', 'Infinix XPAD 30E', '4GB', '128GB', ['Purple', 'Green', 'Blue'], 849_900),
            ]
        );
    }

    private static function itel(): array
    {
        return [
            self::e('Itel', 'Smartphone', 'Itel S26 Ultra', '8GB', '256GB', ['White', 'Black Blue'], 999_900),
            self::e('Itel', 'Smartphone', 'Itel A200', '4GB', '64GB', ['Titanium', 'Blue', 'Orange'], 509_900),
            self::e('Itel', 'Smartphone', 'Itel City 200', '4GB', '128GB', ['Black', 'Silver', 'Purple'], 579_900),
            self::e('Itel', 'Smartphone', 'Itel City 100', '4GB', '256GB', ['Pure Titanium', 'Navy Blue'], 559_900),
        ];
    }

    private static function nubia(): array
    {
        return [
            self::e('Nubia', 'Smartphone', 'Nubia V70', '8GB', '256GB', ['Gold'], 659_900),
            self::e('Nubia', 'Smartphone', 'Nubia V80 Design', '8GB', '256GB', ['Midnight Black', 'Celadon Cyan', 'Pale Amber'], 769_900),
            self::e('Nubia', 'Smartphone', 'Nubia V80 Design', '8GB', '128GB', ['Midnight Black', 'Celadon Cyan', 'Pale Amber'], 699_900),
            self::e('Nubia', 'Smartphone', 'Nubia V70 Design', '8GB', '128GB', ['Green', 'Gray'], 559_900),
            self::e('Nubia', 'Smartphone', 'Nubia V70 Max', '6GB', '128GB', ['Green'], 519_900),
            self::e('Nubia', 'Smartphone', 'ZTE Blade A36', '4GB', '64GB', ['Gold', 'Green', 'Black'], 479_900),
            self::e('Nubia', 'Smartphone', 'ZTE Blade A56', '4GB', '128GB', ['Gold', 'Black'], 529_900),
        ];
    }

    private static function meizu(): array
    {
        return [
            self::e('Meizu', 'Smartphone', 'Meizu Lucky 08', '12GB', '256GB', ['Black'], 944_000),
            self::e('Meizu', 'Smartphone', 'Meizu Note 22', '8GB', '256GB', ['Eclipse Black', 'Titanium Lux'], 798_000),
            self::e('Meizu', 'Smartphone', 'Meizu Note 22', '8GB', '128GB', ['Eclipse Black', 'Titanium Lux', 'Steel Blue'], 751_000),
            self::e('Meizu', 'Smartphone', 'Meizu Note 21 Pro', '8GB', '256GB', ['Blue', 'White'], 699_000),
            self::e('Meizu', 'Smartphone', 'Meizu Mblu 22 Pro', '8GB', '256GB', ['Black', 'Blue'], 503_000),
        ];
    }

    private static function poco(): array
    {
        return [
            self::e('Poco', 'Smartphone', 'POCO X8 Pro Max', '12GB', '512GB', ['White'], 2_385_000),
            self::e('Poco', 'Smartphone', 'POCO M8 Pro', '8GB', '256GB', ['Black', 'Silver', 'Green'], 1_399_000),
            self::e('Poco', 'Smartphone', 'POCO M8', '8GB', '512GB', ['Black', 'Silver', 'Green'], 1_219_000),
            self::e('Poco', 'Smartphone', 'POCO M8', '8GB', '256GB', ['Black', 'Silver', 'Green'], 1_049_000),
            self::e('Poco', 'Smartphone', 'POCO C85', '8GB', '256GB', ['Black', 'Purple', 'Green'], 679_000),
            self::e('Poco', 'Smartphone', 'POCO C85', '6GB', '128GB', ['Black', 'Green', 'Purple'], 589_000),
            self::e('Poco', 'Smartphone', 'POCO C71', '4GB', '128GB', ['Black', 'Blue', 'Gold'], 529_000),
        ];
    }

    private static function realme(): array
    {
        return [
            self::e('Realme', 'Smartphone', 'Realme 15T', '8GB', '256GB', ['Silver', 'Titanium'], 1_599_900),
            self::e('Realme', 'Smartphone', 'Realme C85', '8GB', '256GB', ['Black', 'Blue'], 1_299_000),
            self::e('Realme', 'Smartphone', 'Realme C85', '6GB', '128GB', ['Black', 'Blue'], 1_149_900),
            self::e('Realme', 'Smartphone', 'Realme C71', '6GB', '128GB', ['White'], 799_900),
            self::e('Realme', 'Smartphone', 'Realme Note 80', '4GB', '64GB', ['Black', 'Blue'], 599_900),
        ];
    }

    /**
     * @param  list<string>  $colors
     * @return array{brand: string, category: string, model: string, ram: string, storage: string, colors: list<string>, price: int, warranty_months: int}
     */
    private static function e(
        string $brand,
        string $category,
        string $model,
        string $ram,
        string $storage,
        array $colors,
        int $price,
        int $warrantyMonths = 12,
    ): array {
        return [
            'brand'           => $brand,
            'category'        => $category,
            'model'           => $model,
            'ram'             => $ram,
            'storage'         => $storage,
            'colors'          => $colors,
            'price'           => $price,
            'warranty_months' => $warrantyMonths,
        ];
    }

    private static function defaultProcessor(string $brand, string $category): string
    {
        if ($category === 'Tablet') {
            return 'Tablet chipset';
        }

        return match ($brand) {
            'Apple'  => 'Apple Silicon',
            'Samsung'=> 'Snapdragon / Exynos',
            'Google' => 'Google Tensor',
            'Huawei' => 'Kirin',
            'Xiaomi' => 'Snapdragon / MediaTek',
            default  => 'Mobile chipset',
        };
    }

    private static function colorHex(string $name): string
    {
        $key = strtolower(trim($name));

        return match (true) {
            str_contains($key, 'black') || str_contains($key, 'jet') || str_contains($key, 'onyx') || str_contains($key, 'midnight') || str_contains($key, 'space grey') || str_contains($key, 'charcoal') => '#111111',
            str_contains($key, 'white') || str_contains($key, 'silver') || str_contains($key, 'starlight') || str_contains($key, 'porcelain') => '#F5F5F5',
            str_contains($key, 'blue') || str_contains($key, 'cyan') || str_contains($key, 'navy') || str_contains($key, 'ultramarine') => '#2563EB',
            str_contains($key, 'green') || str_contains($key, 'mint') || str_contains($key, 'sage') => '#16A34A',
            str_contains($key, 'gold') || str_contains($key, 'amber') || str_contains($key, 'brown') => '#C9A66B',
            str_contains($key, 'pink') || str_contains($key, 'rose') || str_contains($key, 'lavender') || str_contains($key, 'lilac') || str_contains($key, 'violet') || str_contains($key, 'purple') => '#A855F7',
            str_contains($key, 'orange') || str_contains($key, 'coral') || str_contains($key, 'red') => '#EA580C',
            str_contains($key, 'gray') || str_contains($key, 'grey') || str_contains($key, 'titanium') => '#6B7280',
            default => '#808080',
        };
    }
}
