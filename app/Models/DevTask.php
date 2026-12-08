<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class DevTask extends Model
{
    use SoftDeletes;

    public const STATUSES = ['backlog' => 'Ideas', 'todo' => 'Por hacer', 'in_progress' => 'En curso', 'review' => 'Revisión', 'done' => 'Hecho'];

    public const TYPES = ['feature' => 'Funcionalidad', 'bug' => 'Error', 'improvement' => 'Mejora', 'chore' => 'Mantenimiento', 'research' => 'Investigación'];

    public const PRIORITIES = ['low' => 'Baja', 'medium' => 'Media', 'high' => 'Alta', 'urgent' => 'Urgente'];

    protected $fillable = [
        'dev_project_id', 'parent_id', 'client_request_id', 'title', 'description', 'type', 'status', 'priority',
        'estimate_minutes', 'due_on', 'completed_at', 'is_billable', 'is_client_visible', 'external_url', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'due_on' => 'date',
            'completed_at' => 'datetime',
            'is_billable' => 'boolean',
            'is_client_visible' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        // La solicitud del cliente sigue el estado de sus tareas.
        $sync = function (DevTask $task) {
            foreach (array_unique(array_filter([$task->client_request_id, $task->getOriginal('client_request_id')])) as $id) {
                ClientRequest::find($id)?->syncWithTasks();
            }
        };

        static::saved($sync);
        static::deleted($sync);
    }

    public function clientRequest(): BelongsTo
    {
        return $this->belongsTo(ClientRequest::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(DevProject::class, 'dev_project_id');
    }

    public function timeEntries(): HasMany
    {
        return $this->hasMany(DevTimeEntry::class);
    }
}
