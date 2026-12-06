<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Módulo Impresión 3D: impresoras, materiales (bobinas), diseños y pedidos.
 * El coste de cada línea sigue la fórmula de la calculadora:
 * material + electricidad + desgaste de máquina + margen de error + insumos.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('printers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('model')->nullable();
            $table->string('technology', 10)->default('fdm');
            $table->decimal('purchase_price', 10, 2)->default(0);
            $table->unsignedInteger('power_watts')->default(0);
            $table->unsignedInteger('lifetime_hours')->default(0);
            $table->decimal('spare_parts_cost', 10, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('materials', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('type', 20)->default('PLA');
            $table->string('brand')->nullable();
            $table->string('color')->nullable();
            $table->char('color_hex', 7)->nullable();
            $table->decimal('cost_per_kg', 8, 2);
            $table->unsignedInteger('initial_grams')->default(1000);
            $table->integer('stock_grams')->default(1000);
            $table->foreignId('supplier_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('print_projects', function (Blueprint $table) {
            $table->id();
            $table->ulid('uuid')->unique();
            $table->string('code', 20)->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->foreignId('client_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 20)->default('idea');
            $table->string('source_url')->nullable();
            $table->string('license', 50)->nullable();
            $table->foreignId('default_material_id')->nullable()->constrained('materials')->nullOnDelete();
            $table->unsignedInteger('estimated_grams')->nullable();
            $table->unsignedInteger('estimated_print_minutes')->nullable();
            $table->foreignId('image_media_id')->nullable()->constrained('media')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('print_orders', function (Blueprint $table) {
            $table->id();
            $table->ulid('uuid')->unique();
            $table->string('number', 20)->unique();
            $table->string('title');
            $table->foreignId('client_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('channel', 20)->default('direct');
            $table->string('status', 20)->default('quote')->index();
            $table->string('billing_status', 20)->default('pending')->index();
            $table->date('ordered_at');
            $table->date('due_on')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->date('paid_at')->nullable();
            $table->string('payment_method', 20)->nullable();
            $table->decimal('shipping_amount', 12, 2)->default(0);
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('tax_total', 12, 2)->default(0);
            $table->decimal('total', 12, 2)->default(0);
            $table->decimal('estimated_cost', 12, 2)->nullable();
            $table->char('currency', 3)->default('EUR');
            $table->timestamp('stock_deducted_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index('updated_at');
        });

        Schema::create('print_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('print_order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('print_project_id')->nullable()->constrained()->nullOnDelete();
            $table->string('description');
            $table->decimal('quantity', 10, 2)->default(1);
            $table->decimal('unit_price', 12, 2);
            $table->decimal('discount_rate', 5, 2)->default(0);
            $table->decimal('tax_rate', 5, 2)->default(0);
            $table->decimal('line_subtotal', 12, 2);
            $table->decimal('line_tax', 12, 2);
            $table->decimal('line_total', 12, 2);
            $table->foreignId('material_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('grams_used')->nullable();
            $table->unsignedInteger('print_minutes')->nullable();
            $table->foreignId('printer_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('consumables_cost', 10, 2)->default(0);
            $table->decimal('unit_cost', 12, 2)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('print_order_items');
        Schema::dropIfExists('print_orders');
        Schema::dropIfExists('print_projects');
        Schema::dropIfExists('materials');
        Schema::dropIfExists('printers');
    }
};
