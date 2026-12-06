<?php

use Database\Seeders\ImportDataTsxSeeder;
use Illuminate\Database\Migrations\Migration;

/**
 * Carga una sola vez el contenido que tenía data.tsx, para que el primer
 * despliegue ya muestre la web completa. Al ser una migración no vuelve a
 * ejecutarse y no pisa lo que edites después desde el panel.
 */
return new class extends Migration
{
    public function up(): void
    {
        (new ImportDataTsxSeeder)->run();
    }

    public function down(): void
    {
        //
    }
};
