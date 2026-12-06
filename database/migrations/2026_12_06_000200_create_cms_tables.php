<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Contenido público de la web (CMS). Ver "Rastler · Contenido público con
 * Inertia y API de gestoría", sección "Modelo de datos mínimo en Laravel".
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('site_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 100)->unique();
            $table->json('value')->nullable();
            $table->timestamps();
        });

        Schema::create('technologies', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->string('slug', 100)->unique();
            $table->timestamps();
        });

        Schema::create('cms_projects', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('title');
            $table->string('type', 20)->default('web');
            $table->string('excerpt', 300)->nullable();
            $table->text('description')->nullable();
            $table->foreignId('cover_media_id')->nullable()->constrained('media')->nullOnDelete();
            $table->string('github_url')->nullable();
            $table->string('demo_url')->nullable();
            $table->string('status', 20)->default('draft')->index();
            $table->boolean('featured')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamp('published_at')->nullable();
            $table->string('seo_title', 70)->nullable();
            $table->string('seo_description', 160)->nullable();
            $table->foreignId('og_media_id')->nullable()->constrained('media')->nullOnDelete();
            $table->boolean('noindex')->default(false);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('cms_project_sections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cms_project_id')->constrained()->cascadeOnDelete();
            $table->string('key', 50);
            $table->string('title');
            $table->text('body')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['cms_project_id', 'key']);
        });

        Schema::create('cms_project_technology', function (Blueprint $table) {
            $table->foreignId('cms_project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('technology_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('sort_order')->default(0);
            $table->primary(['cms_project_id', 'technology_id']);
        });

        Schema::create('cms_services', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('icon', 50)->nullable();
            $table->string('status', 20)->default('draft')->index();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('cms_experiences', function (Blueprint $table) {
            $table->id();
            $table->string('role');
            $table->string('company');
            $table->text('description')->nullable();
            $table->date('started_at');
            $table->date('ended_at')->nullable();
            $table->string('status', 20)->default('draft')->index();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('cms_pages', function (Blueprint $table) {
            $table->id();
            $table->string('key', 50)->unique();
            $table->string('headline')->nullable();
            $table->text('intro')->nullable();
            $table->string('seo_title', 70)->nullable();
            $table->string('seo_description', 160)->nullable();
            $table->foreignId('og_media_id')->nullable()->constrained('media')->nullOnDelete();
            $table->boolean('noindex')->default(false);
            $table->timestamps();
        });

        Schema::create('slug_redirects', function (Blueprint $table) {
            $table->id();
            $table->string('model_type', 50);
            $table->string('old_slug');
            $table->string('new_slug');
            $table->timestamps();
            $table->unique(['model_type', 'old_slug']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('slug_redirects');
        Schema::dropIfExists('cms_pages');
        Schema::dropIfExists('cms_experiences');
        Schema::dropIfExists('cms_services');
        Schema::dropIfExists('cms_project_technology');
        Schema::dropIfExists('cms_project_sections');
        Schema::dropIfExists('cms_projects');
        Schema::dropIfExists('technologies');
        Schema::dropIfExists('site_settings');
    }
};
