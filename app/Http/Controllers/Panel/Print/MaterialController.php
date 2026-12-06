<?php

namespace App\Http\Controllers\Panel\Print;

use App\Http\Controllers\Panel\ResourceController;
use App\Models\Material;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Inventario de bobinas y resinas.
 *
 * @extends ResourceController<Material>
 */
class MaterialController extends ResourceController
{
    protected function model(): string
    {
        return Material::class;
    }

    protected function routeName(): string
    {
        return 'panel.print.materials';
    }

    protected function labels(): array
    {
        return ['plural' => 'Inventario', 'singular' => 'bobina', 'new' => 'Nueva bobina', 'created' => 'Bobina añadida.', 'description' => 'Al entregar un pedido se descuentan los gramos usados de su bobina.'];
    }

    protected function query(): Builder
    {
        return Material::query()->orderByDesc('is_active')->orderBy('type')->orderBy('name');
    }

    protected function columns(): array
    {
        return [
            ['key' => 'color_hex', 'label' => '', 'type' => 'color'],
            ['key' => 'name', 'label' => 'Bobina', 'type' => 'title'],
            ['key' => 'type', 'label' => 'Material'],
            ['key' => 'cost', 'label' => '€/kg'],
            ['key' => 'stock', 'label' => 'Queda', 'type' => 'progress'],
            ['key' => 'is_active', 'label' => 'Activa', 'type' => 'bool'],
        ];
    }

    protected function row(Model $record): array
    {
        return [
            'color_hex' => $record->color_hex,
            'name' => $record->name,
            'type' => $record->type,
            'cost' => number_format((float) $record->cost_per_kg, 2, ',', '.').' €',
            'stock' => [
                'value' => max(0, $record->stock_grams),
                'max' => max(1, $record->initial_grams),
                'label' => number_format(max(0, $record->stock_grams), 0, ',', '.').' g',
            ],
            'is_active' => $record->is_active,
        ];
    }

    protected function form(?Model $record): array
    {
        return [
            ['title' => 'Bobina', 'fields' => [
                ['name' => 'name', 'label' => 'Nombre', 'type' => 'text', 'required' => true, 'hint' => 'P. ej. PLA negro Sunlu.'],
                ['name' => 'type', 'label' => 'Material', 'type' => 'select', 'options' => array_map(fn ($t) => ['value' => $t, 'label' => $t], Material::TYPES)],
                ['name' => 'brand', 'label' => 'Marca', 'type' => 'text'],
                ['name' => 'color', 'label' => 'Color', 'type' => 'text'],
                ['name' => 'color_hex', 'label' => 'Muestra de color', 'type' => 'color'],
                ['name' => 'cost_per_kg', 'label' => 'Precio (€/kg)', 'type' => 'number', 'step' => '0.01'],
                ['name' => 'initial_grams', 'label' => 'Gramos de la bobina', 'type' => 'number'],
                ['name' => 'stock_grams', 'label' => 'Gramos que quedan', 'type' => 'number', 'hint' => 'Se actualiza solo al entregar pedidos; aquí puedes corregirlo.'],
            ]],
            ['title' => 'Estado', 'side' => true, 'fields' => [['name' => 'is_active', 'label' => 'Disponible para imprimir', 'type' => 'checkbox']]],
        ];
    }

    protected function values(?Model $record): array
    {
        return $record
            ? collect($record->only(['name', 'type', 'brand', 'color', 'color_hex', 'cost_per_kg', 'initial_grams', 'stock_grams', 'is_active']))->map(fn ($v) => $v ?? '')->all()
            : ['name' => '', 'type' => 'PLA', 'brand' => '', 'color' => '', 'color_hex' => '#60a5fa', 'cost_per_kg' => 23, 'initial_grams' => 1000, 'stock_grams' => 1000, 'is_active' => true];
    }

    protected function rules(?Model $record): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'string', 'max:20'],
            'brand' => ['nullable', 'string', 'max:100'],
            'color' => ['nullable', 'string', 'max:50'],
            'color_hex' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'cost_per_kg' => ['required', 'numeric', 'min:0'],
            'initial_grams' => ['required', 'integer', 'min:1'],
            'stock_grams' => ['required', 'integer'],
            'is_active' => ['boolean'],
        ];
    }
}
