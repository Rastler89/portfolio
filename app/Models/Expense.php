<?php

namespace App\Models;

use App\Models\Concerns\HasUuidColumn;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Gasto de cualquier área (print3d, webdev, general). Lo consume la
 * gestoría por la API y alimenta el margen de cada módulo.
 */
class Expense extends Model
{
    use HasUuidColumn;
    use SoftDeletes;

    public const AREAS = ['print3d' => 'Impresión 3D', 'webdev' => 'Desarrollo web', 'general' => 'General'];

    public const PAYMENT_METHODS = ['card' => 'Tarjeta', 'transfer' => 'Transferencia', 'cash' => 'Efectivo', 'paypal' => 'PayPal', 'bizum' => 'Bizum'];

    protected $fillable = [
        'area', 'expense_category_id', 'supplier_id', 'expensable_type', 'expensable_id', 'description',
        'supplier_invoice_number', 'expense_date', 'base_amount', 'tax_rate', 'tax_amount',
        'withholding_rate', 'withholding_amount', 'total', 'currency', 'is_deductible', 'payment_method',
        'paid_at', 'attachment_media_id', 'accounting_status', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'expense_date' => 'date',
            'paid_at' => 'date',
            'base_amount' => 'decimal:2',
            'tax_rate' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'withholding_rate' => 'decimal:2',
            'withholding_amount' => 'decimal:2',
            'total' => 'decimal:2',
            'is_deductible' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ExpenseCategory::class, 'expense_category_id');
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function attachment(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'attachment_media_id');
    }

    public function expensable(): MorphTo
    {
        return $this->morphTo();
    }
}
