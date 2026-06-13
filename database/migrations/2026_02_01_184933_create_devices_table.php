<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_variant_id')->constrained('product_variants')->cascadeOnDelete();
            $table->foreignId('supplier_purchase_id')->nullable()->constrained('supplier_purchases')->nullOnDelete();
            $table->foreignId('supplier_purchase_item_id')->nullable()->constrained('supplier_purchase_items')->nullOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('second_purchase_id')->nullable()->constrained('second_phone_purchases')->nullOnDelete();
            $table->string('imei')->unique();
            $table->foreignId('warranty_id')->nullable()->constrained('warranties')->nullOnDelete();
            $table->integer('battery_percentage')->default(100);
            $table->string('condition_grade')->default('NEW');
            $table->string('status')->default('available');
            $table->decimal('purchase_price', 10, 2)->nullable();
            $table->decimal('selling_price', 10, 2)->nullable();
            $table->json('image')->nullable();
            $table->timestamps();

            $table->index(['product_variant_id', 'status', 'order_id']);
            $table->index('supplier_purchase_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('devices');
    }
};
