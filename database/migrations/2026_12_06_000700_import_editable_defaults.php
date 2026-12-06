<?php

use Database\Seeders\EditableDefaultsSeeder;
use Illuminate\Database\Migrations\Migration;

/**
 * Carga una sola vez los textos de la web original en las columnas nuevas
 * (portada, títulos, menú, email de contacto) para que nada cambie al pasar
 * a editarlos desde el panel.
 */
return new class extends Migration
{
    public function up(): void
    {
        (new EditableDefaultsSeeder)->run();
    }

    public function down(): void
    {
        //
    }
};
