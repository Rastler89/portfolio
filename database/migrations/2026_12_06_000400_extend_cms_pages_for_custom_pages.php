<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Las páginas pasan de ser cuatro filas fijas a un listado gestionable:
 * - Las de sistema (home, about-me, services, portfolio) tienen plantilla
 *   propia en React; desde el panel solo se edita su título y su SEO.
 * - Las nuevas usan la plantilla "custom" (título + contenido en Markdown)
 *   y se publican en /{slug}.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cms_pages', function (Blueprint $table) {
            $table->string('title')->default('')->after('key');
            $table->string('slug')->nullable()->unique()->after('title');
            $table->string('template', 30)->default('custom')->after('slug');
            $table->boolean('is_system')->default(false)->after('template');
            $table->longText('body')->nullable()->after('intro');
            $table->string('status', 20)->default('draft')->index()->after('body');
            $table->timestamp('published_at')->nullable()->after('status');
            $table->unsignedInteger('sort_order')->default(0)->after('published_at');
            $table->softDeletes();
        });

        $system = [
            'home' => ['Inicio', '', 1],
            'about-me' => ['Acerca de mi', 'about-me', 2],
            'services' => ['Servicios', 'services', 3],
            'portfolio' => ['Portfolio', 'portfolio', 4],
        ];

        foreach ($system as $key => [$title, $slug, $order]) {
            DB::table('cms_pages')->where('key', $key)->update([
                'title' => $title,
                'slug' => $slug,
                'template' => $key,
                'is_system' => true,
                'status' => 'published',
                'published_at' => now(),
                'sort_order' => $order,
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('cms_pages', function (Blueprint $table) {
            $table->dropSoftDeletes();
            $table->dropUnique(['slug']);
            $table->dropColumn(['title', 'slug', 'template', 'is_system', 'body', 'status', 'published_at', 'sort_order']);
        });
    }
};
