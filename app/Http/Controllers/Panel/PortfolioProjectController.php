<?php

namespace App\Http\Controllers\Panel;

use App\Enums\ContentStatus;
use App\Models\CmsProject;
use App\Models\CmsProjectSection;
use App\Models\SlugRedirect;
use App\Models\Technology;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * @extends ResourceController<CmsProject>
 */
class PortfolioProjectController extends ResourceController
{
    protected function model(): string
    {
        return CmsProject::class;
    }

    protected function routeName(): string
    {
        return 'panel.portfolio';
    }

    protected function labels(): array
    {
        return [
            'plural' => 'Proyectos',
            'singular' => 'proyecto',
            'new' => 'Nuevo proyecto',
            'created' => 'Proyecto creado.',
            'description' => 'Los trabajos que se ven en /portfolio y en su ficha /project/{url}.',
        ];
    }

    protected function query(): Builder
    {
        return CmsProject::query()->with('cover')->orderBy('sort_order')->orderByDesc('published_at');
    }

    protected function columns(): array
    {
        return [
            ['key' => 'cover', 'label' => '', 'type' => 'image'],
            ['key' => 'title', 'label' => 'Proyecto', 'type' => 'title'],
            ['key' => 'path', 'label' => 'URL', 'type' => 'link'],
            ['key' => 'status', 'label' => 'Estado', 'type' => 'status'],
            ['key' => 'featured', 'label' => 'Destacado', 'type' => 'bool'],
            ['key' => 'sort_order', 'label' => 'Orden'],
        ];
    }

    protected function row(Model $record): array
    {
        return [
            'cover' => $record->cover?->url(),
            'title' => $record->title,
            'path' => '/project/'.$record->slug,
            'status' => $record->status->value,
            'featured' => $record->featured,
            'sort_order' => $record->sort_order,
        ];
    }

    protected function publicUrl(Model $record): ?string
    {
        return '/project/'.$record->slug;
    }

    protected function form(?Model $record): array
    {
        return [
            ['title' => 'Proyecto', 'fields' => [
                ['name' => 'title', 'label' => 'Título', 'type' => 'text', 'required' => true],
                ['name' => 'slug', 'label' => 'URL', 'type' => 'text', 'prefix' => '/project/', 'hint' => 'Vacía = se genera desde el título.'],
                ['name' => 'excerpt', 'label' => 'Resumen', 'type' => 'textarea', 'rows' => 2, 'hint' => 'Una o dos frases para tarjetas y buscadores.'],
                ['name' => 'description', 'label' => 'Descripción', 'type' => 'textarea', 'rows' => 6, 'hint' => 'Primer bloque de la ficha, sin título.'],
                ['name' => 'technologies', 'label' => 'Tecnologías', 'type' => 'tags', 'hint' => 'Escribe y pulsa Enter.', 'suggestions' => Technology::orderBy('name')->pluck('name')],
            ]],
            ['title' => 'Secciones de la ficha', 'fields' => [
                ['name' => 'sections', 'label' => 'Secciones', 'type' => 'repeater', 'add_label' => 'Añadir sección',
                    'hint' => 'Cada una sale con su título en la ficha del proyecto. Las vacías no se muestran.',
                    'fields' => [
                        ['name' => 'title', 'label' => 'Título', 'type' => 'text'],
                        ['name' => 'body', 'label' => 'Texto', 'type' => 'textarea', 'rows' => 4],
                    ]],
            ]],
            ['title' => 'Enlaces', 'fields' => [
                ['name' => 'demo_url', 'label' => 'Web o demo', 'type' => 'url'],
                ['name' => 'github_url', 'label' => 'Código fuente (GitHub)', 'type' => 'url'],
            ]],
            ['title' => 'Publicación', 'side' => true, 'fields' => [
                $this->statusField(),
                ['name' => 'type', 'label' => 'Tipo', 'type' => 'select', 'options' => [
                    ['value' => 'web', 'label' => 'Web'],
                    ['value' => 'app', 'label' => 'App'],
                    ['value' => 'game', 'label' => 'Juego'],
                    ['value' => 'print3d', 'label' => 'Impresión 3D'],
                    ['value' => 'other', 'label' => 'Otro'],
                ]],
                ['name' => 'featured', 'label' => 'Destacado en la portada', 'type' => 'checkbox'],
                $this->sortField(),
            ]],
            ['title' => 'Imagen de portada', 'side' => true, 'fields' => [
                ['name' => 'cover', 'label' => 'Portada', 'type' => 'image'],
            ]],
            ['title' => 'SEO', 'side' => true, 'fields' => [
                ['name' => 'seo_title', 'label' => 'Título SEO', 'type' => 'text', 'max' => 70, 'hint' => 'Vacío = el título.'],
                ['name' => 'seo_description', 'label' => 'Descripción SEO', 'type' => 'textarea', 'rows' => 3, 'max' => 160, 'hint' => 'Vacío = el resumen.'],
                ['name' => 'noindex', 'label' => 'Ocultar a los buscadores', 'type' => 'checkbox'],
            ]],
        ];
    }

    protected function values(?Model $record): array
    {
        if (! $record) {
            return [
                'title' => '', 'slug' => '', 'excerpt' => '', 'description' => '', 'technologies' => [],
                'sections' => collect(['Objetivo', 'Público', 'Características', 'Resultados', 'Lecciones aprendidas'])
                    ->map(fn ($title) => ['title' => $title, 'body' => ''])->all(),
                'demo_url' => '', 'github_url' => '', 'status' => ContentStatus::Draft->value, 'type' => 'web',
                'featured' => false, 'sort_order' => (int) CmsProject::max('sort_order') + 1, 'cover' => null,
                'seo_title' => '', 'seo_description' => '', 'noindex' => false,
            ];
        }

        $record->loadMissing(['sections', 'technologies', 'cover']);

        return [
            ...$record->only(['title', 'slug', 'excerpt', 'description', 'demo_url', 'github_url', 'type', 'featured', 'sort_order', 'seo_title', 'seo_description', 'noindex']),
            'status' => $record->status->value,
            'technologies' => $record->technologies->pluck('name')->all(),
            'sections' => $record->sections->map(fn (CmsProjectSection $s) => ['title' => $s->title, 'body' => (string) $s->body])->all(),
            'cover' => $this->imageValue($record->cover),
        ];
    }

    protected function prepare(?Model $record, array $input): array
    {
        $input['slug'] = Str::slug((string) (($input['slug'] ?? '') ?: ($input['title'] ?? '')));

        return $input;
    }

    protected function rules(?Model $record): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:120', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('cms_projects', 'slug')->ignore($record)],
            'excerpt' => ['nullable', 'string', 'max:300'],
            'description' => ['nullable', 'string', 'max:20000'],
            'technologies' => ['array', 'max:30'],
            'technologies.*' => ['string', 'max:100'],
            'sections' => ['array', 'max:30'],
            'sections.*.title' => ['required', 'string', 'max:255'],
            'sections.*.body' => ['nullable', 'string', 'max:20000'],
            'demo_url' => ['nullable', 'url', 'max:255'],
            'github_url' => ['nullable', 'url', 'max:255'],
            'status' => ['required', Rule::enum(ContentStatus::class)],
            'type' => ['required', 'string', 'max:20'],
            'featured' => ['boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'cover' => ['nullable', 'integer', 'exists:media,id'],
            'seo_title' => ['nullable', 'string', 'max:70'],
            'seo_description' => ['nullable', 'string', 'max:160'],
            'noindex' => ['boolean'],
        ];
    }

    protected function persist(Model $record, array $data): void
    {
        $oldSlug = $record->exists ? $record->slug : null;

        $record->fill([
            ...collect($data)->except(['technologies', 'sections', 'cover'])->all(),
            'cover_media_id' => $data['cover'] ?? null,
            'sort_order' => $data['sort_order'] ?? 0,
        ]);

        if ($record->status === ContentStatus::Published && ! $record->published_at) {
            $record->published_at = now();
        }

        $record->save();

        // Secciones: se reescriben en el orden del formulario.
        $record->sections()->delete();
        foreach (array_values($data['sections'] ?? []) as $i => $section) {
            $record->sections()->create([
                'key' => Str::slug($section['title']).'-'.($i + 1),
                'title' => $section['title'],
                'body' => $section['body'] ?? null,
                'sort_order' => $i + 1,
            ]);
        }

        $technologies = collect($data['technologies'] ?? [])
            ->map(fn (string $name) => trim($name))->filter()->unique(fn ($n) => Str::slug($n))->values()
            ->mapWithKeys(fn (string $name, int $i) => [
                Technology::firstOrCreate(['slug' => Str::slug($name)], ['name' => $name])->id => ['sort_order' => $i + 1],
            ]);
        $record->technologies()->sync($technologies->all());

        if ($oldSlug && $oldSlug !== $record->slug) {
            SlugRedirect::redirect('cms_project', $oldSlug, $record->slug);
        }
    }
}
