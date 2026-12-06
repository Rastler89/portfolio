<?php

namespace App\Http\Controllers\Panel\Dev;

use App\Http\Controllers\Controller;
use App\Models\DevTask;
use App\Models\DevTimeEntry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Cronómetro de horas. Solo puede haber uno en marcha: arrancar otro para
 * el que hubiera.
 */
class TimeEntryController extends Controller
{
    public function start(Request $request, DevTask $task): RedirectResponse
    {
        $this->stopRunning($request);

        DevTimeEntry::create([
            'dev_project_id' => $task->dev_project_id,
            'dev_task_id' => $task->id,
            'user_id' => $request->user()->id,
            'started_at' => now(),
            'is_billable' => $task->is_billable,
        ]);

        if (in_array($task->status, ['backlog', 'todo'], true)) {
            $task->update(['status' => 'in_progress']);
        }

        return back();
    }

    public function stop(Request $request): RedirectResponse
    {
        $entry = $this->stopRunning($request);

        return back()->with('success', $entry ? "Registrados {$entry->minutes} min." : 'No había ningún cronómetro en marcha.');
    }

    /**
     * Añadir horas a mano (p. ej. si se olvidó el cronómetro).
     */
    public function store(Request $request, DevTask $task): RedirectResponse
    {
        $data = $request->validate([
            'minutes' => ['required', 'integer', 'min:1', 'max:1440'],
            'description' => ['nullable', 'string', 'max:255'],
        ], [], ['minutes' => 'minutos']);

        DevTimeEntry::create([
            'dev_project_id' => $task->dev_project_id,
            'dev_task_id' => $task->id,
            'user_id' => $request->user()->id,
            'started_at' => now()->subMinutes($data['minutes']),
            'ended_at' => now(),
            'minutes' => $data['minutes'],
            'description' => $data['description'] ?? null,
            'is_billable' => $task->is_billable,
        ]);

        return back()->with('success', "Añadidos {$data['minutes']} min.");
    }

    private function stopRunning(Request $request): ?DevTimeEntry
    {
        $entry = DevTimeEntry::where('user_id', $request->user()->id)->whereNull('ended_at')->latest('started_at')->first();
        $entry?->stop();

        return $entry;
    }
}
