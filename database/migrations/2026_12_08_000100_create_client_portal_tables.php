<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Portal de clientes (/clientes):
 * - client_users: personas de un cliente con acceso al portal (guard «client»).
 * - client_requests: solicitudes de trabajo web. Se revisan en el panel y
 *   de cada una salen una o varias tareas (dev_tasks.client_request_id).
 * - client_request_comments: conversación entre Rastler y el cliente.
 * - print_orders: pedidos hechos desde el portal y su presupuesto.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('client_users', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password')->nullable();
            $table->rememberToken();
            $table->boolean('is_active')->default(true);
            $table->timestamp('invited_at')->nullable();
            $table->timestamp('last_login_at')->nullable();
            $table->timestamps();
        });

        Schema::create('client_requests', function (Blueprint $table) {
            $table->id();
            $table->ulid('uuid')->unique();
            $table->string('number', 20)->unique();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->foreignId('client_user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('dev_project_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->text('description');
            $table->string('priority', 10)->default('medium');
            $table->date('desired_due_on')->nullable();
            $table->string('status', 20)->default('new')->index();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('client_request_comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('client_user_id')->nullable()->constrained()->nullOnDelete();
            $table->text('body');
            $table->timestamps();
        });

        Schema::table('dev_tasks', function (Blueprint $table) {
            $table->foreignId('client_request_id')->nullable()->after('parent_id')->constrained()->nullOnDelete();
            $table->boolean('is_client_visible')->default(true)->after('is_billable');
        });

        Schema::table('print_orders', function (Blueprint $table) {
            $table->foreignId('client_user_id')->nullable()->after('client_id')->constrained()->nullOnDelete();
            $table->text('client_brief')->nullable()->after('notes');
            $table->string('reference_url', 500)->nullable()->after('client_brief');
            $table->timestamp('quote_sent_at')->nullable()->after('reference_url');
            $table->timestamp('quote_answered_at')->nullable()->after('quote_sent_at');
        });
    }

    public function down(): void
    {
        Schema::table('print_orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('client_user_id');
            $table->dropColumn(['client_brief', 'reference_url', 'quote_sent_at', 'quote_answered_at']);
        });

        Schema::table('dev_tasks', function (Blueprint $table) {
            $table->dropConstrainedForeignId('client_request_id');
            $table->dropColumn('is_client_visible');
        });

        Schema::dropIfExists('client_request_comments');
        Schema::dropIfExists('client_requests');
        Schema::dropIfExists('client_users');
    }
};
