<?php

namespace App\Http\Resources\Public;

use App\Models\CmsService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin CmsService
 */
class ServiceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'title' => $this->title,
            'description' => $this->description,
            // Nombre de un icono de lucide-react; React cae en uno por defecto si no lo conoce.
            'icon' => $this->icon,
            'sort_order' => $this->sort_order,
        ];
    }
}
