<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Todo lo que tenía data.tsx pasa a editarse desde el panel:
 * - cms_pages.content: textos e imágenes de cada plantilla (portada, títulos…)
 * - cms_testimonials: testimonios (data.tsx los tenía comentados)
 * - menu_items: la barra de navegación de la web
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cms_pages', function (Blueprint $table) {
            $table->json('content')->nullable()->after('body');
        });

        Schema::create('cms_testimonials', function (Blueprint $table) {
            $table->id();
            $table->string('author_name');
            $table->string('author_role')->nullable();
            $table->string('company')->nullable();
            $table->text('content');
            $table->unsignedTinyInteger('rating')->nullable();
            $table->foreignId('avatar_media_id')->nullable()->constrained('media')->nullOnDelete();
            $table->string('status', 20)->default('draft')->index();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('menu_items', function (Blueprint $table) {
            $table->id();
            $table->string('label', 100);
            $table->string('icon', 50)->nullable();
            $table->string('url');
            $table->boolean('opens_new_tab')->default(false);
            $table->boolean('is_visible')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('menu_items');
        Schema::dropIfExists('cms_testimonials');
        Schema::table('cms_pages', fn (Blueprint $table) => $table->dropColumn('content'));
    }
};
