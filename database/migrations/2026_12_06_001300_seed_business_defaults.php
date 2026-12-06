<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Categorías de gasto y parámetros de la calculadora de impresión (los del
 * ejemplo de Dani: luz 0,35 €/kWh, 5 % de error, ×3 de ganancia, insumos +30 %).
 */
return new class extends Migration
{
    public function up(): void
    {
        $categories = [
            ['Filamento', 'print3d', '600'], ['Resina', 'print3d', '600'], ['Repuestos', 'print3d', '622'],
            ['Herramientas', null, '629'], ['Mantenimiento', null, '622'], ['Electricidad', null, '628'],
            ['Envíos', null, '624'], ['Software y suscripciones', 'webdev', '629'], ['Hosting y dominios', 'webdev', '629'],
            ['Formación', null, '629'], ['Otros', null, '629'],
        ];

        foreach ($categories as [$name, $area, $account]) {
            DB::table('expense_categories')->insertOrIgnore([
                'name' => $name, 'slug' => Str::slug($name), 'area' => $area,
                'accounting_account' => $account, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        DB::table('site_settings')->insertOrIgnore([
            'key' => 'print_settings',
            'value' => json_encode([
                'electricity_kwh_price' => 0.35,
                'error_rate' => 5,
                'profit_multiplier' => 3,
                'consumables_markup' => 30,
                'tax_rate' => 0,
            ]),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        //
    }
};
