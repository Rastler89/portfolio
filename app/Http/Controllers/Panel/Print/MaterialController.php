<?php

namespace App\Http\Controllers\Panel\Print;

use App\Http\Controllers\Panel\ResourceController;
use App\Models\Material;
use App\Services\Print\FilamentPriceFetcher;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;

/**
 * Tipos de filamento con su precio. Sin stock: si tienen enlace a la tienda,
 * el precio por kg se actualiza solo cada día (filaments:update-prices).
 *
 * @extends ResourceController<Material>
 */
class MaterialController extends ResourceController
{
    public function __construct(private readonly FilamentPriceFetcher $prices) {}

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
        return [
            'plural' => 'Filamentos',
            'singular' => 'filamento',
            'new' => 'Nuevo filamento',
            'created' => 'Filamento añadido.',
            'description' => 'Tipos de filamento y su precio. Con el enlace a la tienda, el precio se actualiza solo cada mañana.',
        ];
    }

    protected function actions(): array
    {
        return [['label' => 'Actualizar precios ahora', 'href' => route('panel.print.materials.prices', absolute: false), 'method' => 'post']];
    }

    protected function query(): Builder
    {
        return Material::query()->orderByDesc('is_active')->orderBy('type')->orderBy('name');
    }

    protected function columns(): array
    {
        return [
            ['key' => 'color_hex', 'label' => '', 'type' => 'color'],
            ['key' => 'name', 'label' => 'Filamento', 'type' => 'title'],
            ['key' => 'type', 'label' => 'Tipo'],
            ['key' => 'brand', 'label' => 'Marca'],
            ['key' => 'cost_per_kg', 'label' => '€/kg', 'type' => 'money'],
            ['key' => 'price_status', 'label' => 'Precio automático'],
        ];
    }

    protected function row(Model $record): array
    {
        $status = match (true) {
            ! $record->product_url => 'Manual',
            ! $record->auto_update_price => 'Desactivado',
            (bool) $record->price_check_error => '⚠ '.$record->price_check_error,
            (bool) $record->price_checked_at => 'Actualizado '.$record->price_checked_at->diffForHumans(),
            default => 'Pendiente',
        };

        return [
            ...$record->only(['color_hex', 'name', 'type', 'brand']),
            'cost_per_kg' => (float) $record->cost_per_kg,
            'price_status' => $status,
        ];
    }

    protected function form(?Model $record): array
    {
        $checked = $record?->price_checked_at
            ? 'Última comprobación: '.$record->price_checked_at->timezone('Europe/Madrid')->format('d/m/Y H:i').($record->price_check_error ? " — {$record->price_check_error}" : ' — correcta')
            : null;

        return [
            ['title' => 'Filamento', 'fields' => [
                ['name' => 'name', 'label' => 'Nombre', 'type' => 'text', 'required' => true, 'hint' => 'P. ej. PLA Basic negro.'],
                ['name' => 'type', 'label' => 'Tipo', 'type' => 'select', 'options' => array_map(fn ($t) => ['value' => $t, 'label' => $t], Material::TYPES)],
                ['name' => 'brand', 'label' => 'Marca', 'type' => 'text'],
                ['name' => 'color', 'label' => 'Color', 'type' => 'text'],
                ['name' => 'color_hex', 'label' => 'Muestra de color', 'type' => 'color'],
            ]],
            ['title' => 'Precio', 'fields' => [
                ['name' => 'product_url', 'label' => 'Enlace al producto en la tienda', 'type' => 'url', 'hint' => 'Funciona con la mayoría de tiendas (Bambu Lab, Elegoo, Sunlu, PcComponentes…). Si la URL lleva ?variant=, se usa el precio de esa variante. Amazon no suele dejar.'],
                ['name' => 'spool_grams', 'label' => 'Peso de la bobina (g)', 'type' => 'number', 'hint' => 'Para pasar el precio de la bobina a €/kg.'],
                ['name' => 'auto_update_price', 'label' => 'Actualizar el precio automáticamente cada día', 'type' => 'checkbox'],
                ['name' => 'cost_per_kg', 'label' => 'Precio (€/kg)', 'type' => 'number', 'step' => '0.01', 'hint' => $checked ?? 'Si hay enlace, se rellena solo al guardar.'],
            ]],
            ['title' => 'Estado', 'side' => true, 'fields' => [['name' => 'is_active', 'label' => 'Disponible en la calculadora', 'type' => 'checkbox']]],
        ];
    }

    protected function values(?Model $record): array
    {
        return $record
            ? [
                ...collect($record->only(['name', 'type', 'brand', 'color', 'color_hex', 'product_url']))->map(fn ($v) => $v ?? '')->all(),
                'cost_per_kg' => (float) $record->cost_per_kg,
                'spool_grams' => $record->spool_grams,
                'auto_update_price' => $record->auto_update_price,
                'is_active' => $record->is_active,
            ]
            : ['name' => '', 'type' => 'PLA', 'brand' => '', 'color' => '', 'color_hex' => '#60a5fa', 'product_url' => '', 'spool_grams' => 1000, 'auto_update_price' => true, 'cost_per_kg' => 23, 'is_active' => true];
    }

    protected function rules(?Model $record): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'string', 'max:20'],
            'brand' => ['nullable', 'string', 'max:100'],
            'color' => ['nullable', 'string', 'max:50'],
            'color_hex' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'product_url' => ['nullable', 'url:https,http', 'max:500'],
            'spool_grams' => ['required', 'integer', 'min:1', 'max:100000'],
            'auto_update_price' => ['boolean'],
            'cost_per_kg' => ['required', 'numeric', 'min:0'],
            'is_active' => ['boolean'],
        ];
    }

    protected function persist(Model $record, array $data): void
    {
        $urlChanged = ($data['product_url'] ?? null) !== $record->product_url || (int) $data['spool_grams'] !== (int) $record->spool_grams;

        $record->fill($data)->save();

        // Al poner o cambiar el enlace, se comprueba el precio en el momento.
        if ($record->product_url && $record->auto_update_price && $urlChanged) {
            $this->prices->update($record);
        }
    }

    public function updatePrices(): RedirectResponse
    {
        $materials = Material::where('auto_update_price', true)->whereNotNull('product_url')->get();

        $failed = $materials->filter(fn (Material $m) => $this->prices->update($m)->price_check_error)->count();

        return back()->with(
            $failed ? 'error' : 'success',
            $materials->isEmpty()
                ? 'Ningún filamento tiene enlace a su tienda.'
                : 'Precios actualizados: '.($materials->count() - $failed)." de {$materials->count()}.".($failed ? ' Revisa los marcados con ⚠.' : ''),
        );
    }
}
