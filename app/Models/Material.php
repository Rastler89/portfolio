<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Tipo de filamento (o resina) con su precio. No lleva stock: el precio por
 * kg puede actualizarse solo leyendo la página del producto (product_url).
 */
class Material extends Model
{
    public const TYPES = ['PLA', 'PLA+', 'PLA Silk', 'PLA Matte', 'PETG', 'ABS', 'ASA', 'TPU', 'Nylon', 'PC', 'Resina', 'Otro'];

    protected $fillable = [
        'name', 'type', 'brand', 'color', 'color_hex', 'cost_per_kg', 'spool_grams', 'product_url',
        'auto_update_price', 'last_spool_price', 'price_checked_at', 'price_check_error', 'supplier_id', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'cost_per_kg' => 'decimal:2',
            'spool_grams' => 'integer',
            'last_spool_price' => 'decimal:2',
            'price_checked_at' => 'datetime',
            'auto_update_price' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }
}
