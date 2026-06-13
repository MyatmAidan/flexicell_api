<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class PhoneModelSeeder extends Seeder
{
    public function run(): void
    {
        PhoneProductCatalog::seedPhoneModelsWithResolution();
    }
}
