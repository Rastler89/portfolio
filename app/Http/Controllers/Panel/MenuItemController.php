<?php

namespace App\Http\Controllers\Panel;

use App\Models\MenuItem;
use Illuminate\Database\Eloquent\Model;

/**
 * @extends ResourceController<MenuItem>
 */
class MenuItemController extends ResourceController
{
    protected function model(): string
    {
        return MenuItem::class;
    }

    protected function routeName(): string
    {
        return 'panel.menu';
    }

    protected function labels(): array
    {
        return ['plural' => 'Menú', 'singular' => 'enlace', 'new' => 'Nuevo enlace', 'created' => 'Enlace creado.', 'description' => 'Los iconos de la barra de navegación de la web.'];
    }

    protected function columns(): array
    {
        return [
            ['key' => 'icon', 'label' => '', 'type' => 'icon'],
            ['key' => 'label', 'label' => 'Texto', 'type' => 'title'],
            ['key' => 'url', 'label' => 'Enlace', 'type' => 'link'],
            ['key' => 'is_visible', 'label' => 'Visible', 'type' => 'bool'],
            ['key' => 'sort_order', 'label' => 'Orden'],
        ];
    }

    protected function row(Model $record): array
    {
        return $record->only(['icon', 'label', 'url', 'is_visible', 'sort_order']);
    }

    protected function form(?Model $record): array
    {
        return [
            ['title' => 'Enlace', 'fields' => [
                ['name' => 'label', 'label' => 'Texto', 'type' => 'text', 'required' => true, 'hint' => 'Se usa como etiqueta accesible del icono.'],
                ['name' => 'url', 'label' => 'Enlace', 'type' => 'text', 'required' => true, 'hint' => 'Una ruta de la web (/portfolio, /contacto) o una URL completa.'],
                ['name' => 'icon', 'label' => 'Icono', 'type' => 'icon'],
                ['name' => 'opens_new_tab', 'label' => 'Abrir en otra pestaña', 'type' => 'checkbox'],
            ]],
            ['title' => 'Publicación', 'side' => true, 'fields' => [
                ['name' => 'is_visible', 'label' => 'Visible en la web', 'type' => 'checkbox'],
                $this->sortField(),
            ]],
        ];
    }

    protected function values(?Model $record): array
    {
        return $record
            ? $record->only(['label', 'url', 'icon', 'opens_new_tab', 'is_visible', 'sort_order'])
            : ['label' => '', 'url' => '/', 'icon' => 'HomeIcon', 'opens_new_tab' => false, 'is_visible' => true, 'sort_order' => (int) MenuItem::max('sort_order') + 1];
    }

    protected function rules(?Model $record): array
    {
        return [
            'label' => ['required', 'string', 'max:100'],
            'url' => ['required', 'string', 'max:255', 'regex:/^(\/|https?:\/\/|mailto:)/'],
            'icon' => ['nullable', 'string', 'max:50'],
            'opens_new_tab' => ['boolean'],
            'is_visible' => ['boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ];
    }

    protected function persist(Model $record, array $data): void
    {
        $record->fill([...$data, 'sort_order' => $data['sort_order'] ?? 0])->save();
    }
}
