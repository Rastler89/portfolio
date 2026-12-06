<?php

namespace App\Http\Resources\Public;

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
            // Markdown convertido en el servidor; el HTML crudo que se escriba se elimina.
            'body_html' => $this->when(
                $this->template === CmsPage::TEMPLATE_CUSTOM,
                fn () => Str::markdown((string) $this->body, ['html_input' => 'strip', 'allow_unsafe_links' => false]),
            ),
            'seo' => [
                'title' => $this->seo_title ?: $this->title,
                'description' => $this->seo_description
                    ?: ($this->body ? Str::limit(trim(strip_tags(Str::markdown($this->body))), 155) : null),
                'og_image' => $this->ogImage?->url(),
                'noindex' => $this->noindex,
            ],
        ];
    }
}
