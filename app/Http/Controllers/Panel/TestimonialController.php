<?php

namespace App\Http\Controllers\Panel;

use App\Enums\ContentStatus;
use App\Models\CmsTestimonial;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

/**
 * @extends ResourceController<CmsTestimonial>
 */
class TestimonialController extends ResourceController
{
    protected function model(): string
    {
        return CmsTestimonial::class;
    }

    protected function routeName(): string
    {
        return 'panel.testimonials';
    }

    protected function labels(): array
    {
        return ['plural' => 'Testimonios', 'singular' => 'testimonio', 'new' => 'Nuevo testimonio', 'created' => 'Testimonio creado.', 'description' => 'Opiniones de clientes. La web aún no tiene sección para mostrarlos.'];
    }

    protected function title(Model $record): string
    {
        return $record->author_name;
    }

    protected function columns(): array
    {
        return [
            ['key' => 'author_name', 'label' => 'Autor', 'type' => 'title'],
            ['key' => 'company', 'label' => 'Empresa'],
            ['key' => 'rating', 'label' => 'Valoración'],
            ['key' => 'status', 'label' => 'Estado', 'type' => 'status'],
        ];
    }

    protected function row(Model $record): array
    {
        return [
            'author_name' => $record->author_name,
            'company' => $record->company,
            'rating' => $record->rating ? str_repeat('★', $record->rating) : '',
            'status' => $record->status->value,
        ];
    }

    protected function form(?Model $record): array
    {
        return [
            ['title' => 'Testimonio', 'fields' => [
                ['name' => 'author_name', 'label' => 'Nombre', 'type' => 'text', 'required' => true],
                ['name' => 'author_role', 'label' => 'Cargo', 'type' => 'text'],
                ['name' => 'company', 'label' => 'Empresa', 'type' => 'text'],
                ['name' => 'content', 'label' => 'Testimonio', 'type' => 'textarea', 'rows' => 5, 'required' => true],
                ['name' => 'rating', 'label' => 'Valoración', 'type' => 'select', 'options' => [
                    ['value' => '', 'label' => 'Sin valoración'],
                    ...array_map(fn ($n) => ['value' => (string) $n, 'label' => str_repeat('★', $n)], [5, 4, 3, 2, 1]),
                ]],
            ]],
            ['title' => 'Publicación', 'side' => true, 'fields' => [$this->statusField(), $this->sortField()]],
            ['title' => 'Foto', 'side' => true, 'fields' => [['name' => 'avatar', 'label' => 'Foto', 'type' => 'image']]],
        ];
    }

    protected function values(?Model $record): array
    {
        return $record ? [
            ...$record->only(['author_name', 'author_role', 'company', 'content', 'sort_order']),
            'rating' => $record->rating ? (string) $record->rating : '',
            'status' => $record->status->value,
            'avatar' => $this->imageValue($record->avatar),
        ] : ['author_name' => '', 'author_role' => '', 'company' => '', 'content' => '', 'rating' => '', 'status' => ContentStatus::Draft->value, 'sort_order' => 0, 'avatar' => null];
    }

    protected function rules(?Model $record): array
    {
        return [
            'author_name' => ['required', 'string', 'max:255'],
            'author_role' => ['nullable', 'string', 'max:255'],
            'company' => ['nullable', 'string', 'max:255'],
            'content' => ['required', 'string', 'max:3000'],
            'rating' => ['nullable', 'integer', 'between:1,5'],
            'status' => ['required', Rule::enum(ContentStatus::class)],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'avatar' => ['nullable', 'integer', 'exists:media,id'],
        ];
    }

    protected function persist(Model $record, array $data): void
    {
        $record->fill([
            ...collect($data)->except('avatar')->all(),
            'avatar_media_id' => $data['avatar'] ?? null,
            'sort_order' => $data['sort_order'] ?? 0,
        ])->save();
    }
}
