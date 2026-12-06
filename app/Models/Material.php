<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Bobina de filamento o botella de resina, con su stock en gramos.
 */
class Material extends Model
{
    public const TYPES = ['PLA', 'PETG', 'ABS', 'ASA', 'TPU', 'Resina', 'Otro'];

    protected $fillable = ['name', 'type', 'brand', 'color', 'color_hex', 'cost_per_kg', 'initial_grams', 'stock_grams', 'supplier_id', 'is_active'];

    protected function casts(): array
    {
        return [
            'cost_per_kg' => 'decimal:2',
            'initial_grams' => 'integer',
            'stock_grams' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }
}
