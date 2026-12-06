<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Media extends Model
{
    protected $table = 'media';

    protected $fillable = [
        'disk', 'path', 'original_name', 'mime_type', 'size_bytes',
        'width', 'height', 'alt', 'title', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer',
            'width' => 'integer',
            'height' => 'integer',
        ];
    }

    public function url(): string
    {
        return Storage::disk($this->disk)->url($this->path);
    }

    /**
     * Forma común en las props: url, ancho, alto y alt.
     *
     * @return array{url: string, width: int|null, height: int|null, alt: string|null}
     */
    public function toImage(?string $fallbackAlt = null): array
    {
        return [
            'url' => $this->url(),
            'width' => $this->width,
            'height' => $this->height,
            'alt' => $this->alt ?? $fallbackAlt,
        ];
    }
}
