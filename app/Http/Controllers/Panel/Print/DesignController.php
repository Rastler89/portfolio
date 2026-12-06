<?php

namespace App\Http\Controllers\Panel\Print;

use App\Http\Controllers\Panel\Concerns\SelectOptions;
use App\Http\Controllers\Panel\ResourceController;
use App\Models\Material;
use App\Models\PrintProject;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

/**
 * Catálogo de diseños/modelos 3D que se imprimen en los pedidos.
 *
 * @extends ResourceController<PrintProject>
 */
class DesignController extends ResourceController
{
    use SelectOptions;

    protected function model(): string
    {
        return PrintProject::class;
    }

    protected function routeName(): string
    {
        return 'panel.print.designs';
    }

    protected function labels(): array
    {
        return ['plural' => 'Diseños', 'singular' => 'diseño', 'new' => 'Nuevo diseño', 'created' => 'Diseño creado.', 'description' => 'Modelos propios o de terceros, con sus tiempos y gramos estimados.'];
    }

    protected function query(): Builder
    {
        return PrintProject::query()->with(['client', 'image'])->latest();
    }

    protected function title(Model $record): string
    {
        return "{$record->code} · {$record->name}";
    }

    protected function columns(): array
    {
        return [
            ['key' => 'image', 'label' => '', 'type' => 'image'],
            ['key' => 'name', 'label' => 'Diseño', 'type' => 'title'],
            ['key' => 'code', 'label' => 'Código'],
            ['key' => 'client', 'label' => 'Cliente'],
            ['key' => 'estimate', 'label' => 'Estimación'],
            ['key' => 'status_label', 'label' => 'Estado'],
        ];
    }

    protected function row(Model $record): array
    {
        $minutes = $record->estimated_print_minutes;

        return [
            'image' => $record->image?->url(),
            'name' => $record->name,
            'code' => $record->code,
            'client' => $record->client?->name ?? 'Propio',
            'estimate' => trim(($minutes ? intdiv($minutes, 60).' h '.($minutes % 60).' min · ' : '').($record->estimated_grams ? "{$record->estimated_grams} g" : ''), ' ·'),
            'status_label' => PrintProject::STATUSES[$record->status] ?? $record->status,
        ];
    }

    protected function form(?Model $record): array
    {
        return [
            ['title' => 'Diseño', 'fields' => [
                ['name' => 'name', 'label' => 'Nombre', 'type' => 'text', 'required' => true],
                ['name' => 'description', 'label' => 'Descripción', 'type' => 'textarea', 'rows' => 3],
                ['name' => 'client_id', 'label' => 'Cliente', 'type' => 'select', 'options' => $this->clientOptions(), 'hint' => 'Vacío = diseño propio o de catálogo.'],
                ['name' => 'source_url', 'label' => 'Origen (Printables, MakerWorld…)', 'type' => 'url'],
                ['name' => 'license', 'label' => 'Licencia', 'type' => 'text', 'hint' => 'Importante si vendes modelos de terceros.'],
            ]],
            ['title' => 'Impresión', 'fields' => [
                ['name' => 'default_material_id', 'label' => 'Material habitual', 'type' => 'select', 'options' => $this->options(Material::orderBy('name')->pluck('name', 'id')->all(), 'Sin definir')],
                ['name' => 'estimated_print_minutes', 'label' => 'Tiempo de impresión (minutos)', 'type' => 'number'],
                ['name' => 'estimated_grams', 'label' => 'Gramos', 'type' => 'number'],
                ['name' => 'notes', 'label' => 'Notas (ajustes, soportes, relleno…)', 'type' => 'textarea', 'rows' => 3],
            ]],
            ['title' => 'Estado', 'side' => true, 'fields' => [
                ['name' => 'status', 'label' => 'Estado', 'type' => 'select', 'options' => $this->options(PrintProject::STATUSES)],
            ]],
            ['title' => 'Foto', 'side' => true, 'fields' => [['name' => 'image', 'label' => 'Foto', 'type' => 'image']]],
        ];
    }

    protected function values(?Model $record): array
    {
        if (! $record) {
            return ['name' => '', 'description' => '', 'client_id' => '', 'source_url' => '', 'license' => '', 'default_material_id' => '', 'estimated_print_minutes' => null, 'estimated_grams' => null, 'notes' => '', 'status' => 'idea', 'image' => null];
        }

        return [
            ...collect($record->only(['name', 'description', 'source_url', 'license', 'notes', 'status']))->map(fn ($v) => $v ?? '')->all(),
            'client_id' => (string) ($record->client_id ?? ''),
            'default_material_id' => (string) ($record->default_material_id ?? ''),
            'estimated_print_minutes' => $record->estimated_print_minutes,
            'estimated_grams' => $record->estimated_grams,
            'image' => $this->imageValue($record->image),
        ];
    }

    protected function rules(?Model $record): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'client_id' => ['nullable', 'exists:clients,id'],
            'source_url' => ['nullable', 'url', 'max:255'],
            'license' => ['nullable', 'string', 'max:50'],
            'default_material_id' => ['nullable', 'exists:materials,id'],
            'estimated_print_minutes' => ['nullable', 'integer', 'min:0'],
            'estimated_grams' => ['nullable', 'integer', 'min:0'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'status' => ['required', Rule::in(array_keys(PrintProject::STATUSES))],
            'image' => ['nullable', 'integer', 'exists:media,id'],
        ];
    }

    protected function persist(Model $record, array $data): void
    {
        $record->fill([...collect($data)->except('image')->all(), 'image_media_id' => $data['image'] ?? null]);
        $record->code ??= PrintProject::nextCode();
        $record->save();
    }
}
