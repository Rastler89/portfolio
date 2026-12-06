<?php

namespace App\Models;

use App\Enums\ContentStatus;
use App\Models\Concerns\HasPublishedScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Página de la web. Las de sistema (is_system) tienen plantilla propia en
 * React y URL fija; las demás usan la plantilla "custom" en /{slug}.
 */
class CmsPage extends Model
{
    use HasPublishedScope;
    use SoftDeletes;

    public const TEMPLATE_CUSTOM = 'custom';

    /**
     * Primeros segmentos de URL que ya usa la aplicación: una página no
     * puede llamarse así.
     */
    public const RESERVED_SLUGS = [
        'about-me', 'api', 'build', 'favicon.ico', 'panel', 'portfolio', 'project',
        'robots.txt', 'services', 'sitemap.xml', 'storage', 'up',
    ];

    protected $fillable = [
        'key', 'title', 'slug', 'template', 'is_system', 'headline', 'intro', 'body', 'content',
        'status', 'published_at', 'sort_order', 'seo_title', 'seo_description', 'og_media_id', 'noindex',
    ];

    protected function casts(): array
    {
        return [
            'status' => ContentStatus::class,
            'is_system' => 'boolean',
            'content' => 'array',
            'noindex' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    public function ogImage(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'og_media_id');
    }

    public function path(): string
    {
        return '/'.ltrim((string) $this->slug, '/');
    }
}
