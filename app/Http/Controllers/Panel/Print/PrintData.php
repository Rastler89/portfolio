<?php

namespace App\Http\Controllers\Panel\Print;

use App\Models\Client;
use App\Models\Material;
use App\Models\Printer;
use App\Models\PrintProject;
use App\Services\Print\PrintSettings;

/**
 * Catálogos que necesitan la calculadora y el formulario de pedidos.
 */
trait PrintData
{
    /** @return array<string, mixed> */
    protected function catalogs(): array
    {
        return [
            'printers' => Printer::where('is_active', true)->orderBy('name')->get()->map(fn (Printer $p) => [
                'id' => $p->id, 'name' => $p->name, 'power_watts' => $p->power_watts, 'wear_per_hour' => round($p->wearPerHour(), 5),
            ]),
            'materials' => Material::where('is_active', true)->orderBy('type')->orderBy('name')->get()->map(fn (Material $m) => [
                'id' => $m->id, 'name' => $m->name, 'type' => $m->type, 'color_hex' => $m->color_hex,
                'cost_per_kg' => (float) $m->cost_per_kg, 'stock_grams' => $m->stock_grams,
            ]),
            'designs' => PrintProject::whereIn('status', ['ready', 'testing'])->orderBy('name')->get(['id', 'code', 'name', 'estimated_grams', 'estimated_print_minutes', 'default_material_id']),
            'clients' => Client::orderBy('name')->get(['id', 'name']),
            'settings' => PrintSettings::get(),
        ];
    }
}
