<?php

use Illuminate\Database\Migrations\Migration;

/**
 * @deprecated Variant specs live on product_variants; devices link via product_variant_id.
 */
return new class extends Migration
{
    public function up(): void
    {
        // No-op
    }

    public function down(): void
    {
        // No-op
    }
};
