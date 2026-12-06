<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Los filamentos dejan de llevar stock: son tipos de filamento con su
 * precio, que puede actualizarse solo desde la página del producto.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('materials', function (Blueprint $table) {
            $table->dropColumn(['initial_grams', 'stock_grams']);
        });

        Schema::table('materials', function (Blueprint $table) {
            $table->unsignedInteger('spool_grams')->default(1000)->after('cost_per_kg');
            $table->string('product_url', 500)->nullable()->after('spool_grams');
            $table->boolean('auto_update_price')->default(true)->after('product_url');
            $table->decimal('last_spool_price', 8, 2)->nullable()->after('auto_update_price');
            $table->timestamp('price_checked_at')->nullable()->after('last_spool_price');
            $table->string('price_check_error')->nullable()->after('price_checked_at');
        });

        Schema::table('print_orders', function (Blueprint $table) {
            $table->dropColumn('stock_deducted_at');
        });
    }

    public function down(): void
    {
        Schema::table('print_orders', fn (Blueprint $table) => $table->timestamp('stock_deducted_at')->nullable());
        Schema::table('materials', function (Blueprint $table) {
            $table->dropColumn(['spool_grams', 'product_url', 'auto_update_price', 'last_spool_price', 'price_checked_at', 'price_check_error']);
            $table->unsignedInteger('initial_grams')->default(1000);
            $table->integer('stock_grams')->default(1000);
        });
    }
};
