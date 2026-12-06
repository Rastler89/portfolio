<?php

namespace App\Http\Resources\Public;

use App\Models\CmsProject;
use App\Models\CmsProjectSection;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Ficha completa de /project/{slug}: tarjeta + descripción, secciones y SEO.
 *
 * @mixin CmsProject
 */
class ProjectDetailResource extends ProjectCardResource
{
    public function toArray(Request $request): array
    {
        return [
            ...parent::toArray($request),
            'description' => $this->description,
            // Las secciones vacías no viajan: React pinta un h2 por cada una.
            'sections' => $this->sections
                ->filter(fn (CmsProjectSection $s) => filled($s->body))
                ->map(fn (CmsProjectSection $s) => [
                    'key' => $s->key,
                    'title' => $s->title,
                    'body' => $s->body,
                ])->values(),
            'seo' => [
                'title' => $this->seo_title ?: $this->title,
                'description' => $this->seo_description
                    ?: Str::limit((string) ($this->excerpt ?: $this->description), 155),
                'og_image' => ($this->ogImage ?? $this->cover)?->url(),
                'noindex' => $this->noindex,
            ],
        ];
    }
}
