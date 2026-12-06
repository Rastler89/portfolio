<?php

namespace App\Http\Requests\Panel;

use App\Enums\ContentStatus;
use App\Models\CmsPage;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        if (! $this->page()?->is_system) {
            $this->merge(['slug' => Str::slug((string) ($this->input('slug') ?: $this->input('title')))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $page = $this->page();

        // De las páginas de sistema solo se edita el título y el SEO.
        $custom = $page?->is_system ? [] : [
            'slug' => [
                'required', 'string', 'max:100', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::notIn(CmsPage::RESERVED_SLUGS),
                Rule::unique('cms_pages', 'slug')->ignore($page),
            ],
            'body' => ['nullable', 'string', 'max:100000'],
            'status' => ['required', Rule::enum(ContentStatus::class)],
        ];

        return [
            'title' => ['required', 'string', 'max:255'],
            ...$custom,
            'seo_title' => ['nullable', 'string', 'max:70'],
            'seo_description' => ['nullable', 'string', 'max:160'],
            'noindex' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'slug.regex' => 'Solo minúsculas, números y guiones (p. ej. sobre-el-taller).',
            'slug.not_in' => 'Esa URL la usa ya la web.',
            'slug.unique' => 'Ya hay otra página con esa URL.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'title' => 'título',
            'slug' => 'URL',
            'body' => 'contenido',
            'status' => 'estado',
            'seo_title' => 'título SEO',
            'seo_description' => 'descripción SEO',
        ];
    }

    private function page(): ?CmsPage
    {
        $page = $this->route('page');

        return $page instanceof CmsPage ? $page : null;
    }
}
