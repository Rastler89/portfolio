<?php

namespace App\Http\Controllers\Panel;

use App\Cms\PageTemplates;
use App\Enums\ContentStatus;
use App\Models\CmsPage;
use App\Models\SlugRedirect;
use App\Support\RichText;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Páginas de la web. Las fijas (Inicio, Sobre mí, Servicios, Portfolio)
 * editan sus textos e imágenes según su plantilla (App\Cms\PageTemplates);
 * las nuevas tienen editor visual y URL propia.
 *
 * @extends ResourceController<CmsPage>
 */
class PageController extends ResourceController
{
    protected function model(): string
    {
        return CmsPage::class;
    }

    protected function routeName(): string
    {
        return 'panel.pages';
    }

    protected function labels(): array
    {
        return [
            'plural' => 'Páginas',
            'singular' => 'página',
            'new' => 'Nueva página',
            'created' => 'Página creada.',
            'description' => 'Las páginas fijas de la web (candado) y las que crees nuevas.',
        ];
    }

    protected function query(): Builder
    {
        return CmsPage::query()->orderByDesc('is_system')->orderBy('sort_order')->orderBy('title');
    }

    protected function columns(): array
    {
        return [
            ['key' => 'title', 'label' => 'Título', 'type' => 'title'],
            ['key' => 'path', 'label' => 'URL', 'type' => 'link'],
            ['key' => 'status', 'label' => 'Estado', 'type' => 'status'],
            ['key' => 'updated_at', 'label' => 'Actualizada', 'type' => 'datetime'],
        ];
    }

    protected function row(Model $record): array
    {
        return [
            'title' => $record->title,
            'locked' => $record->is_system,
            'path' => $record->path(),
            'status' => $record->status->value,
            'updated_at' => $record->updated_at?->toIso8601String(),
        ];
    }

    protected function publicUrl(Model $record): ?string
    {
        return $record->path();
    }

    protected function deletable(Model $record): bool
    {
        return ! $record->is_system;
    }

    protected function form(?Model $record): array
    {
        $seo = ['title' => 'SEO', 'side' => true, 'fields' => [
            ['name' => 'seo_title', 'label' => 'Título SEO', 'type' => 'text', 'max' => 70, 'hint' => 'Vacío = el título.'],
            ['name' => 'seo_description', 'label' => 'Descripción SEO', 'type' => 'textarea', 'rows' => 3, 'max' => 160, 'hint' => 'Vacío = inicio del contenido.'],
            ['name' => 'noindex', 'label' => 'Ocultar a los buscadores', 'type' => 'checkbox'],
        ]];

        if ($record?->is_system) {
            $fields = array_map(
                fn (array $field) => [...$field, 'name' => 'content.'.$field['name']],
                PageTemplates::fields($record->template),
            );

            return [
                ['title' => 'Página', 'fields' => [
                    ['name' => 'title', 'label' => 'Título', 'type' => 'text', 'required' => true, 'hint' => "Página fija de la web ({$record->path()}). Su diseño está en el código; aquí editas sus textos e imágenes."],
                ]],
                ['title' => 'Contenido', 'fields' => $fields],
                $seo,
            ];
        }

        return [
            ['title' => 'Contenido', 'fields' => [
                ['name' => 'title', 'label' => 'Título', 'type' => 'text', 'required' => true],
                ['name' => 'slug', 'label' => 'URL', 'type' => 'text', 'prefix' => '/', 'hint' => 'Vacía = se genera desde el título.'],
                ['name' => 'body', 'label' => 'Contenido', 'type' => 'richtext'],
            ]],
            ['title' => 'Publicación', 'side' => true, 'fields' => [$this->statusField()]],
            $seo,
        ];
    }

    protected function values(?Model $record): array
    {
        if (! $record) {
            return ['title' => '', 'slug' => '', 'body' => '', 'status' => ContentStatus::Draft->value, 'seo_title' => '', 'seo_description' => '', 'noindex' => false];
        }

        $values = [
            ...$record->only(['title', 'slug', 'seo_title', 'seo_description', 'noindex']),
            'status' => $record->status->value,
        ];

        return $record->is_system
            ? [...$values, 'content' => PageTemplates::forForm($record->template, $record->content)]
            : [...$values, 'body' => (string) $record->body];
    }

    protected function prepare(?Model $record, array $input): array
    {
        if (! $record?->is_system) {
            $input['slug'] = Str::slug((string) (($input['slug'] ?? '') ?: ($input['title'] ?? '')));
        }

        return $input;
    }

    protected function rules(?Model $record): array
    {
        $common = [
            'title' => ['required', 'string', 'max:255'],
            'seo_title' => ['nullable', 'string', 'max:70'],
            'seo_description' => ['nullable', 'string', 'max:160'],
            'noindex' => ['boolean'],
        ];

        if ($record?->is_system) {
            return [...$common, 'content' => ['array'], ...PageTemplates::rules($record->template)];
        }

        return [
            ...$common,
            'slug' => [
                'required', 'string', 'max:100', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::notIn(CmsPage::RESERVED_SLUGS),
                Rule::unique('cms_pages', 'slug')->ignore($record),
            ],
            'body' => ['nullable', 'string', 'max:200000'],
            'status' => ['required', Rule::enum(ContentStatus::class)],
        ];
    }

    protected function attributes(): array
    {
        return [
            'title' => 'título', 'slug' => 'URL', 'body' => 'contenido', 'status' => 'estado',
            'seo_title' => 'título SEO', 'seo_description' => 'descripción SEO',
        ];
    }

    protected function persist(Model $record, array $data): void
    {
        if ($record->is_system) {
            // De las páginas fijas no cambia ni la URL ni el estado.
            $record->fill([
                ...collect($data)->only(['title', 'seo_title', 'seo_description', 'noindex'])->all(),
                'content' => [...($record->content ?? []), ...PageTemplates::clean($record->template, $data['content'] ?? [])],
            ])->save();

            return;
        }

        $oldSlug = $record->exists ? $record->slug : null;

        $record->fill([
            ...collect($data)->except('body')->all(),
            'body' => RichText::sanitize($data['body'] ?? null),
        ]);

        if (! $record->exists) {
            $record->key = 'page-'.Str::lower((string) Str::ulid());
            $record->template = CmsPage::TEMPLATE_CUSTOM;
            $record->is_system = false;
            $record->sort_order = (int) CmsPage::max('sort_order') + 1;
        }

        if ($record->status === ContentStatus::Published && ! $record->published_at) {
            $record->published_at = now();
        }

        $record->save();

        if ($oldSlug && $oldSlug !== $record->slug) {
            SlugRedirect::redirect('cms_page', $oldSlug, $record->slug);
        }
    }
}
