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

    public const CHANNELS = ['direct' => 'Directo', 'web' => 'Web', 'wallapop' => 'Wallapop', 'etsy' => 'Etsy', 'portal' => 'Portal de clientes', 'other' => 'Otro'];

    protected $fillable = [
        'number', 'title', 'client_id', 'channel', 'status', 'billing_status', 'ordered_at', 'due_on',
        'delivered_at', 'paid_at', 'payment_method', 'shipping_amount', 'subtotal', 'tax_total', 'total',
        'estimated_cost', 'currency', 'notes',
        'client_user_id', 'client_brief', 'reference_url', 'quote_sent_at', 'quote_answered_at',
    ];

    protected function casts(): array
    {
        return [
            'ordered_at' => 'date',
            'due_on' => 'date',
            'paid_at' => 'date',
            'delivered_at' => 'datetime',
            'shipping_amount' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'tax_total' => 'decimal:2',
            'total' => 'decimal:2',
            'estimated_cost' => 'decimal:2',
            'quote_sent_at' => 'datetime',
            'quote_answered_at' => 'datetime',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function clientUser(): BelongsTo
    {
        return $this->belongsTo(ClientUser::class);
    }

    /**
     * Pedido del portal con el presupuesto enviado y pendiente de respuesta.
     */
    public function awaitsClientAnswer(): bool
    {
        return $this->status === 'quote' && $this->quote_sent_at !== null && $this->quote_answered_at === null;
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
