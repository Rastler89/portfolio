<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Printer extends Model
{
    protected $fillable = ['name', 'model', 'technology', 'purchase_price', 'power_watts', 'lifetime_hours', 'spare_parts_cost', 'is_active'];

    protected function casts(): array
    {
        return [
            'purchase_price' => 'decimal:2',
            'spare_parts_cost' => 'decimal:2',
            'power_watts' => 'integer',
            'lifetime_hours' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Desgaste por hora: (precio + repuestos) / vida útil.
     */
    public function wearPerHour(): float
    {
        return $this->lifetime_hours > 0
            ? ((float) $this->purchase_price + (float) $this->spare_parts_cost) / $this->lifetime_hours
            : 0.0;
    }
}
