<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Datos de desarrollo. En producción el contenido de la web lo carga la
     * migración import_data_tsx_content una sola vez.
     */
    public function run(): void
    {
        $this->call([ImportDataTsxSeeder::class, EditableDefaultsSeeder::class]);

        User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);
    }
}
