<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CmsProjectSection extends Model
{
    protected $fillable = ['cms_project_id', 'key', 'title', 'body', 'sort_order'];

    public function project(): BelongsTo
    {
        return $this->belongsTo(CmsProject::class, 'cms_project_id');
    }
}
