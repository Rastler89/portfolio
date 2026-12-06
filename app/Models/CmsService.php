<?php

namespace App\Models;

use App\Enums\ContentStatus;
use App\Models\Concerns\HasPublishedScope;
use Illuminate\Database\Eloquent\Model;

class CmsService extends Model
{
    use HasPublishedScope;

    protected $fillable = ['slug', 'title', 'description', 'icon', 'status', 'sort_order'];

    protected function casts(): array
    {
        return [
            'status' => ContentStatus::class,
        ];
    }
}
