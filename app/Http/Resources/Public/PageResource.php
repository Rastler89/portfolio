<?php

namespace App\Http\Resources\Public;

use App\Models\CmsPage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Textos y SEO de una página fija (home, about-me, services, portfolio).
 *
 * @mixin CmsPage
 */
class PageResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'key' => $this->key,
            'headline' => $this->headline,
            'intro' => $this->intro,
            'seo' => [
                'title' => $this->seo_title,
                'description' => $this->seo_description,
                'og_image' => $this->ogImage?->url(),
                'noindex' => $this->noindex,
            ],
        ];
    }
}
