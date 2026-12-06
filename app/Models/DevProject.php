<?php

namespace App\Models;

use App\Models\Concerns\HasUuidColumn;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class DevProject extends Model
{
    use HasUuidColumn;
    use SoftDeletes;

    public const STATUSES = [
        'lead' => 'Contacto', 'planning' => 'Planificación', 'in_progress' => 'En curso',
        'on_hold' => 'En pausa', 'completed' => 'Terminado', 'cancelled' => 'Cancelado',
    ];

    public const BILLING_TYPES = ['fixed' => 'Precio cerrado', 'hourly' => 'Por horas', 'retainer' => 'Cuota mensual', 'internal' => 'Interno'];

    protected $fillable = [
        'code', 'name', 'slug', 'client_id', 'status', 'billing_type', 'budget_amount', 'hourly_rate',
        'started_on', 'due_on', 'completed_on', 'repository_url', 'production_url', 'staging_url', 'description', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'budget_amount' => 'decimal:2',
            'hourly_rate' => 'decimal:2',
            'started_on' => 'date',
            'due_on' => 'date',
            'completed_on' => 'date',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(DevTask::class)->orderBy('sort_order');
    }

    public function timeEntries(): HasMany
    {
        return $this->hasMany(DevTimeEntry::class);
    }

    public static function nextCode(): string
    {
        $last = static::withTrashed()->where('code', 'like', 'WEB-%')->orderByDesc('id')->value('code');
        $n = $last ? ((int) substr($last, 4)) + 1 : 1;

        return sprintf('WEB-%04d', $n);
    }
}
