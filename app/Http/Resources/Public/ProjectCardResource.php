<?php

namespace App\Http\Resources\Public;

use App\Models\CmsProject;
use App\Models\Technology;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Proyecto en listas (/portfolio, home): solo los campos de la tarjeta.
 *
 * @mixin CmsProject
 */
class ProjectCardResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'title' => $this->title,
            'type' => $this->type,
            'excerpt' => $this->excerpt,
            'cover' => $this->cover?->toImage($this->title),
            'github_url' => $this->github_url ?: null,
            'demo_url' => $this->demo_url ?: null,
            'has_detail_page' => $this->hasDetailPage(),
            'technologies' => $this->technologies->map(fn (Technology $t) => [
                'name' => $t->name,
                'slug' => $t->slug,
            ])->values(),
        ];
    }
}
