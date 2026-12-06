<?php

namespace App\Http\Controllers\Panel\Print;

use App\Http\Controllers\Panel\ResourceController;
use App\Models\Printer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * @extends ResourceController<Printer>
 */
class PrinterController extends ResourceController
{
    protected function model(): string
    {
        return Printer::class;
    }

    protected function routeName(): string
    {
        return 'panel.print.printers';
    }

    protected function labels(): array
    {
        return ['plural' => 'Impresoras', 'singular' => 'impresora', 'new' => 'Nueva impresora', 'created' => 'Impresora creada.', 'description' => 'Sus datos calculan la luz y el desgaste de cada pieza.'];
    }

    protected function query(): Builder
    {
        return Printer::query()->orderByDesc('is_active')->orderBy('name');
    }

    protected function columns(): array
    {
        return [
            ['key' => 'name', 'label' => 'Impresora', 'type' => 'title'],
            ['key' => 'power', 'label' => 'Consumo'],
            ['key' => 'wear', 'label' => 'Desgaste / hora'],
            ['key' => 'is_active', 'label' => 'Activa', 'type' => 'bool'],
        ];
    }

    protected function row(Model $record): array
    {
        return [
            'name' => $record->name,
            'power' => "{$record->power_watts} W",
            'wear' => number_format($record->wearPerHour(), 3, ',', '.').' €',
            'is_active' => $record->is_active,
        ];
    }

    protected function form(?Model $record): array
    {
        return [
            ['title' => 'Impresora', 'fields' => [
                ['name' => 'name', 'label' => 'Nombre', 'type' => 'text', 'required' => true, 'hint' => 'P. ej. Bambu Lab A1.'],
                ['name' => 'technology', 'label' => 'Tecnología', 'type' => 'select', 'options' => [['value' => 'fdm', 'label' => 'Filamento (FDM)'], ['value' => 'sla', 'label' => 'Resina (SLA)']]],
                ['name' => 'purchase_price', 'label' => 'Precio de compra (€)', 'type' => 'number', 'step' => '0.01'],
                ['name' => 'power_watts', 'label' => 'Consumo medio (W)', 'type' => 'number'],
                ['name' => 'lifetime_hours', 'label' => 'Vida útil estimada (horas)', 'type' => 'number'],
                ['name' => 'spare_parts_cost', 'label' => 'Repuestos durante su vida útil (€)', 'type' => 'number', 'step' => '0.01'],
            ]],
            ['title' => 'Estado', 'side' => true, 'fields' => [['name' => 'is_active', 'label' => 'En uso', 'type' => 'checkbox']]],
        ];
    }

    protected function values(?Model $record): array
    {
        return $record
            ? $record->only(['name', 'technology', 'purchase_price', 'power_watts', 'lifetime_hours', 'spare_parts_cost', 'is_active'])
            : ['name' => 'Bambu Lab A1', 'technology' => 'fdm', 'purchase_price' => 299, 'power_watts' => 95, 'lifetime_hours' => 4320, 'spare_parts_cost' => 140, 'is_active' => true];
    }

    protected function rules(?Model $record): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'technology' => ['required', 'in:fdm,sla'],
            'purchase_price' => ['required', 'numeric', 'min:0'],
            'power_watts' => ['required', 'integer', 'min:0'],
            'lifetime_hours' => ['required', 'integer', 'min:0'],
            'spare_parts_cost' => ['required', 'numeric', 'min:0'],
            'is_active' => ['boolean'],
        ];
    }
}
