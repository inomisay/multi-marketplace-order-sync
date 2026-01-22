<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // Drop old unique on (platform, platform_order_number)
            $table->dropUnique('orders_platform_platform_order_number_unique');
            // Add scoped unique per integration
            $table->unique(['integration_id', 'platform_order_number'], 'orders_integration_order_unique');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropUnique('orders_integration_order_unique');
            $table->unique(['platform', 'platform_order_number'], 'orders_platform_platform_order_number_unique');
        });
    }
};
