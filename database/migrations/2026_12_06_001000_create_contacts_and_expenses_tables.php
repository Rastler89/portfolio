<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Núcleo compartido por Impresión 3D, Desarrollo web y Facturación:
 * clientes, proveedores y gastos. Ver «Rastler · Esquema de base de datos».
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clients', function (Blueprint $table) {
            $table->id();
            $table->ulid('uuid')->unique();
            $table->string('type', 20)->default('individual');
            $table->string('name');
            $table->string('legal_name')->nullable();
            $table->string('tax_id', 20)->nullable()->index();
            $table->string('email')->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('address_line')->nullable();
            $table->string('city', 100)->nullable();
            $table->string('postal_code', 10)->nullable();
            $table->string('province', 100)->nullable();
            $table->char('country', 2)->default('ES');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index('updated_at');
        });

        Schema::create('expense_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('slug', 100)->unique();
            $table->string('area', 20)->nullable();
            $table->string('accounting_account', 10)->nullable();
            $table->boolean('is_deductible_default')->default(true);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->ulid('uuid')->unique();
            $table->string('name');
            $table->string('legal_name')->nullable();
            $table->string('tax_id', 20)->nullable()->index();
            $table->string('email')->nullable();
            $table->string('website')->nullable();
            $table->char('country', 2)->default('ES');
            $table->foreignId('default_expense_category_id')->nullable()->constrained('expense_categories')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index('updated_at');
        });

        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->ulid('uuid')->unique();
            $table->string('area', 20)->index();
            $table->foreignId('expense_category_id')->constrained()->restrictOnDelete();
            $table->foreignId('supplier_id')->nullable()->constrained()->nullOnDelete();
            $table->nullableMorphs('expensable');
            $table->string('description');
            $table->string('supplier_invoice_number', 50)->nullable();
            $table->date('expense_date')->index();
            $table->decimal('base_amount', 12, 2);
            $table->decimal('tax_rate', 5, 2)->default(21);
            $table->decimal('tax_amount', 12, 2)->default(0);
            $table->decimal('withholding_rate', 5, 2)->default(0);
            $table->decimal('withholding_amount', 12, 2)->default(0);
            $table->decimal('total', 12, 2);
            $table->char('currency', 3)->default('EUR');
            $table->boolean('is_deductible')->default(true);
            $table->string('payment_method', 20)->nullable();
            $table->date('paid_at')->nullable();
            $table->foreignId('attachment_media_id')->nullable()->constrained('media')->nullOnDelete();
            $table->string('accounting_status', 20)->default('pending')->index();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index('updated_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('suppliers');
        Schema::dropIfExists('expense_categories');
        Schema::dropIfExists('clients');
    }
};
