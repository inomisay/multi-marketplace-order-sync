<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('integration_id')->constrained()->cascadeOnDelete();
            $table->string('platform')->index(); // e.g., 'trendyol', 'amazon'
            $table->string('platform_order_number');
            $table->string('platform_shipment_id')->nullable();

            $table->string('platform_status'); // The raw status from the API

            $table->decimal('total_price', 10, 2);
            $table->string('currency', 3)->default('TRY');

            $table->string('customer_first_name')->nullable();
            $table->string('customer_last_name')->nullable();

            $table->timestamp('order_date');

            $table->json('raw_data')->nullable(); // Store full response for debugging

            $table->timestamps();

            // Ensure unique order per platform
            $table->unique(['platform', 'platform_order_number']);
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();

            $table->string('product_name');
            $table->integer('quantity');
            $table->decimal('unit_price', 10, 2);
            $table->string('sku')->nullable();
            $table->string('currency', 3)->default('TRY');

            $table->string('platform_line_item_id')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
    }
};
