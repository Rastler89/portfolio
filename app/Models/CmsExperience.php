<?php

namespace App\Models;

use App\Enums\ContentStatus;
use App\Models\Concerns\HasPublishedScope;
use Illuminate\Database\Eloquent\Model;

class CmsExperience extends Model
{
    use HasPublishedScope;

    protected $fillable = ['role', 'company', 'description', 'started_at', 'ended_at', 'status', 'sort_order'];

    protected function casts(): array
    {
        return [
            'status' => ContentStatus::class,
            'started_at' => 'date',
            'ended_at' => 'date',
        ];
    }
}
