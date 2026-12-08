<?php

namespace App\Models;

use App\Models\Concerns\HasUuidColumn;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Solicitud de trabajo web hecha por un cliente desde el portal. Rastler la
 * revisa y la convierte en una o varias tareas del kanban.
 */
class ClientRequest extends Model
{
    use HasUuidColumn;
    use SoftDeletes;

    public const STATUSES = [
        'new' => 'Recibida',
        'reviewing' => 'En revisión',
        'accepted' => 'En curso',
        'done' => 'Completada',
        'rejected' => 'Rechazada',
    ];

    public const PRIORITIES = ['low' => 'Baja', 'medium' => 'Normal', 'high' => 'Alta', 'urgent' => 'Urgente'];

    protected $fillable = [
        'client_id', 'client_user_id', 'dev_project_id', 'title', 'description',
        'priority', 'desired_due_on', 'status', 'closed_at',
    ];

    protected function casts(): array
    {
        return [
            'desired_due_on' => 'date',
            'closed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (ClientRequest $request) {
            $request->number ??= static::nextNumber();
        });
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(ClientUser::class, 'client_user_id');
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(DevProject::class, 'dev_project_id');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(DevTask::class)->orderBy('id');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(ClientRequestComment::class)->orderBy('id');
    }

    public function setStatus(string $status): void
    {
        $this->status = $status;
        $this->closed_at = in_array($status, ['done', 'rejected'], true) ? ($this->closed_at ?? now()) : null;
        $this->save();
    }

    /**
     * Recalcula el estado a partir de sus tareas: si todas están hechas, la
     * solicitud se completa; si se reabre alguna, vuelve a «En curso».
     */
    public function syncWithTasks(): void
    {
        if ($this->status === 'rejected') {
            return;
        }

        $tasks = $this->tasks()->get(['status']);

        if ($tasks->isEmpty()) {
            return;
        }

        $this->setStatus($tasks->every(fn (DevTask $t) => $t->status === 'done') ? 'done' : 'accepted');
    }

    public static function nextNumber(): string
    {
        $prefix = 'SOL-'.now()->year.'-';
        $last = static::withTrashed()->where('number', 'like', $prefix.'%')->orderByDesc('number')->value('number');
        $n = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        return $prefix.str_pad((string) $n, 4, '0', STR_PAD_LEFT);
    }
}
