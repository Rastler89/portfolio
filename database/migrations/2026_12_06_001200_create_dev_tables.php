<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Módulo Desarrollo web: proyectos, tareas (kanban) y horas dedicadas.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dev_projects', function (Blueprint $table) {
            $table->id();
            $table->ulid('uuid')->unique();
            $table->string('code', 20)->unique();
            $table->string('name');
            $table->string('slug')->unique();
            $table->foreignId('client_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 20)->default('planning')->index();
            $table->string('billing_type', 20)->default('fixed');
            $table->decimal('budget_amount', 12, 2)->nullable();
            $table->decimal('hourly_rate', 8, 2)->nullable();
            $table->date('started_on')->nullable();
            $table->date('due_on')->nullable();
            $table->date('completed_on')->nullable();
            $table->string('repository_url')->nullable();
            $table->string('production_url')->nullable();
            $table->string('staging_url')->nullable();
            $table->text('description')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('dev_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dev_project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('dev_tasks')->nullOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('type', 20)->default('feature');
            $table->string('status', 20)->default('todo');
            $table->string('priority', 10)->default('medium');
            $table->unsignedInteger('estimate_minutes')->nullable();
            $table->date('due_on')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->boolean('is_billable')->default(true);
            $table->string('external_url')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();
            $table->index(['dev_project_id', 'status', 'sort_order']);
        });

        Schema::create('dev_time_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dev_project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('dev_task_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->constrained();
            $table->timestamp('started_at');
            $table->timestamp('ended_at')->nullable();
            $table->unsignedInteger('minutes')->nullable();
            $table->string('description')->nullable();
            $table->boolean('is_billable')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dev_time_entries');
        Schema::dropIfExists('dev_tasks');
        Schema::dropIfExists('dev_projects');
    }
};
