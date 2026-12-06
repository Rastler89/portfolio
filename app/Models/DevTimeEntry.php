<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DevTimeEntry extends Model
{
    protected $fillable = ['dev_project_id', 'dev_task_id', 'user_id', 'started_at', 'ended_at', 'minutes', 'description', 'is_billable'];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
            'is_billable' => 'boolean',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(DevProject::class, 'dev_project_id');
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(DevTask::class, 'dev_task_id');
    }

    /**
     * Para el cronómetro: cierra la entrada y calcula los minutos.
     */
    public function stop(): void
    {
        $this->ended_at = now();
        $this->minutes = max(1, (int) round($this->started_at->diffInMinutes($this->ended_at)));
        $this->save();
    }
}
