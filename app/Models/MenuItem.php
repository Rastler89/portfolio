<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Enlace de la barra de navegación de la web.
 */
class MenuItem extends Model
{
    protected $fillable = ['label', 'icon', 'url', 'opens_new_tab', 'is_visible', 'sort_order'];

    protected function casts(): array
    {
        return [
            'opens_new_tab' => 'boolean',
            'is_visible' => 'boolean',
        ];
    }
}
