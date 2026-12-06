<?php

namespace App\Models;

use App\Enums\ContentStatus;
use App\Models\Concerns\HasPublishedScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class CmsProject extends Model
{
    use HasPublishedScope;
    use SoftDeletes;

    protected $fillable = [
        'slug', 'title', 'type', 'excerpt', 'description', 'cover_media_id',
        'github_url', 'demo_url', 'status', 'featured', 'sort_order', 'published_at',
        'seo_title', 'seo_description', 'og_media_id', 'noindex',
    ];

    protected function casts(): array
    {
        return [
            'status' => ContentStatus::class,
            'featured' => 'boolean',
            'noindex' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    public function sections(): HasMany
    {
        return $this->hasMany(CmsProjectSection::class)->orderBy('sort_order');
    }

    public function technologies(): BelongsToMany
    {
        return $this->belongsToMany(Technology::class, 'cms_project_technology')
            ->withPivot('sort_order')
            ->orderByPivot('sort_order');
    }

    public function cover(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'cover_media_id');
    }

    public function ogImage(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'og_media_id');
    }

    /**
     * Hay ficha de detalle si la descripción o alguna sección tiene texto.
     */
    public function hasDetailPage(): bool
    {
        if (filled($this->description)) {
            return true;
        }

        return $this->sections->contains(fn (CmsProjectSection $section) => filled($section->body));
    }
}
