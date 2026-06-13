<?php

use Illuminate\Database\Migrations\Migration;

/**
 * Legacy migration — schema is defined in create_* migrations for fresh installs.
 */
return new class extends Migration
{
    public function up(): void
    {
        // No-op: product_variants, devices.product_variant_id, and order_items.product_variant_id
        // are created in their respective create migrations.
    }

    public function down(): void
    {
        // No-op
    }
};
