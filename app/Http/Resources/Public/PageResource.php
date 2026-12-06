<?php

namespace App\Http\Resources\Public;

use App\Cms\PageTemplates;
use App\Models\CmsPage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;

/**
 * Textos y SEO de una página. Las de sistema solo usan `seo`; las
 * personalizadas también `title` y `body` (Markdown).
 *
 * @mixin CmsPage
 */
class PageResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'key' => $this->key,
            'title' => $this->title,
            'path' => $this->path(),
            'template' => $this->template,
            'headline' => $this->headline,
            'intro' => $this->intro,
            // HTML del editor visual, ya limpiado al guardar (App\Support\RichText).
            'body_html' => $this->when($this->template === CmsPage::TEMPLATE_CUSTOM, fn () => (string) $this->body),
            // Textos e imágenes editables de las páginas fijas.
            'content' => $this->when($this->is_system, fn () => PageTemplates::resolve($this->template, $this->content)),
            'seo' => [
                'title' => $this->seo_title ?: $this->title,
                'description' => $this->seo_description
                    ?: ($this->body ? Str::limit(trim(html_entity_decode(strip_tags($this->body))), 155) : null),
                'og_image' => $this->ogImage?->url(),
                'noindex' => $this->noindex,
            ],
        ];
    }
}
