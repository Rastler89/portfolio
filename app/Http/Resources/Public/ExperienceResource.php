<?php

namespace App\Http\Resources\Public;

use App\Models\CmsExperience;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin CmsExperience
 */
class ExperienceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'role' => $this->role,
            'company' => $this->company,
            'description' => $this->description,
            'started_at' => $this->started_at->format('Y-m'),
            'ended_at' => $this->ended_at?->format('Y-m'),
            'is_current' => $this->ended_at === null,
        ];
    }
}
