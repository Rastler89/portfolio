<?php

namespace App\Models;

use App\Enums\ContentStatus;
use App\Models\Concerns\HasPublishedScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CmsTestimonial extends Model
{
    use HasPublishedScope;

    protected $fillable = ['author_name', 'author_role', 'company', 'content', 'rating', 'avatar_media_id', 'status', 'sort_order'];

    protected function casts(): array
    {
        return [
            'status' => ContentStatus::class,
            'rating' => 'integer',
        ];
    }

    public function avatar(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'avatar_media_id');
    }
}
