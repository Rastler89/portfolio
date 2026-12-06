<?php

namespace App\Http\Controllers\Panel;

use App\Enums\ContentStatus;
use App\Models\CmsService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * @extends ResourceController<CmsService>
 */
class ServiceController extends ResourceController
{
    protected function model(): string
    {
        return CmsService::class;
    }

    protected function routeName(): string
    {
        return 'panel.services';
    }

    protected function labels(): array
    {
        return ['plural' => 'Servicios', 'singular' => 'servicio', 'new' => 'Nuevo servicio', 'created' => 'Servicio creado.', 'description' => 'Las tarjetas del carrusel de /services.'];
    }

    protected function columns(): array
    {
        return [
            ['key' => 'icon', 'label' => '', 'type' => 'icon'],
            ['key' => 'title', 'label' => 'Servicio', 'type' => 'title'],
            ['key' => 'status', 'label' => 'Estado', 'type' => 'status'],
            ['key' => 'sort_order', 'label' => 'Orden'],
        ];
    }

    protected function row(Model $record): array
    {
        return ['icon' => $record->icon, 'title' => $record->title, 'status' => $record->status->value, 'sort_order' => $record->sort_order];
    }

    protected function form(?Model $record): array
    {
        return [
            ['title' => 'Servicio', 'fields' => [
                ['name' => 'title', 'label' => 'Título', 'type' => 'text', 'required' => true],
                ['name' => 'description', 'label' => 'Descripción', 'type' => 'textarea', 'rows' => 4],
                ['name' => 'icon', 'label' => 'Icono', 'type' => 'icon'],
            ]],
            ['title' => 'Publicación', 'side' => true, 'fields' => [$this->statusField(), $this->sortField()]],
        ];
    }

    protected function values(?Model $record): array
    {
        return $record
            ? [...$record->only(['title', 'description', 'icon', 'sort_order']), 'status' => $record->status->value]
            : ['title' => '', 'description' => '', 'icon' => 'Pencil', 'status' => ContentStatus::Published->value, 'sort_order' => (int) CmsService::max('sort_order') + 1];
    }

    protected function rules(?Model $record): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'icon' => ['nullable', 'string', 'max:50'],
            'status' => ['required', Rule::enum(ContentStatus::class)],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ];
    }

    protected function persist(Model $record, array $data): void
    {
        $record->fill([...$data, 'sort_order' => $data['sort_order'] ?? 0]);

        if (! $record->exists || $record->isDirty('title')) {
            $base = Str::slug($data['title']);
            $slug = $base;
            for ($i = 2; CmsService::where('slug', $slug)->whereKeyNot($record->getKey())->exists(); $i++) {
                $slug = "{$base}-{$i}";
            }
            $record->slug = $slug;
        }

        $record->save();
    }
}
