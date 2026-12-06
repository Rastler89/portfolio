<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CmsPage extends Model
{
    protected $fillable = ['key', 'headline', 'intro', 'seo_title', 'seo_description', 'og_media_id', 'noindex'];

    protected function casts(): array
    {
        return [
            'noindex' => 'boolean',
        ];
    }

    public function ogImage(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'og_media_id');
    }
}
