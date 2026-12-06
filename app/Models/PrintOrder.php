<?php

namespace App\Models;

use App\Models\Concerns\HasUuidColumn;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Pedido de impresión. Dos estados independientes: producción (status) y
 * cobro (billing_status).
 */
class PrintOrder extends Model
{
    use HasUuidColumn;
    use SoftDeletes;

    public const STATUSES = [
        'quote' => 'Presupuesto',
        'confirmed' => 'Pendiente',
        'in_production' => 'Imprimiendo',
        'ready' => 'Impreso',
        'delivered' => 'Entregado',
        'cancelled' => 'Cancelado',
    ];

    public const BILLING_STATUSES = [
        'pending' => 'Por cobrar',
        'paid' => 'Cobrado',
        'not_billable' => 'Sin cobro',
    ];

    public const CHANNELS = ['direct' => 'Directo', 'web' => 'Web', 'wallapop' => 'Wallapop', 'etsy' => 'Etsy', 'other' => 'Otro'];

    protected $fillable = [
        'number', 'title', 'client_id', 'channel', 'status', 'billing_status', 'ordered_at', 'due_on',
        'delivered_at', 'paid_at', 'payment_method', 'shipping_amount', 'subtotal', 'tax_total', 'total',
        'estimated_cost', 'currency', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'ordered_at' => 'date',
            'due_on' => 'date',
            'paid_at' => 'date',
            'delivered_at' => 'datetime',
            'stock_deducted_at' => 'datetime',
            'shipping_amount' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'tax_total' => 'decimal:2',
            'total' => 'decimal:2',
            'estimated_cost' => 'decimal:2',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PrintOrderItem::class)->orderBy('sort_order');
    }

    public static function nextNumber(): string
    {
        $prefix = 'PED-'.now()->year.'-';
        $last = static::withTrashed()->where('number', 'like', $prefix.'%')->orderByDesc('number')->value('number');
        $n = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        return $prefix.str_pad((string) $n, 4, '0', STR_PAD_LEFT);
    }
}
