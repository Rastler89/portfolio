<?php

namespace App\Http\Controllers\Portal;

use App\Models\DevProject;
use App\Models\DevTask;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Proyectos web del cliente y el estado de sus tareas. Solo se ven las
 * tareas marcadas como visibles; nunca horas, importes ni notas internas.
 */
class ProjectController extends PortalController
{
    public function index(Request $request): Response
    {
        $projects = DevProject::where('client_id', $this->clientId($request))
            ->where('status', '!=', 'lead')
            ->orderByRaw("status in ('completed', 'cancelled')")
            ->latest('updated_at')
            ->with(['tasks' => fn ($q) => $q->where('is_client_visible', true)->with('clientRequest:id,uuid,number')])
            ->get();

        return Inertia::render('Portal/Projects/Index', [
            'projects' => $projects->map(fn (DevProject $p) => [
                'uuid' => $p->uuid,
                'code' => $p->code,
                'name' => $p->name,
                'status' => DevProject::STATUSES[$p->status] ?? $p->status,
                'is_closed' => in_array($p->status, ['completed', 'cancelled'], true),
                'due_on' => $p->due_on?->toDateString(),
                'production_url' => $p->production_url,
                'staging_url' => $p->staging_url,
                'progress' => [
                    'done' => $p->tasks->where('status', 'done')->count(),
                    'total' => $p->tasks->count(),
                ],
                'tasks' => $p->tasks->map(fn (DevTask $t) => [
                    'id' => $t->id,
                    'title' => $t->title,
                    'type' => DevTask::TYPES[$t->type] ?? $t->type,
                    'status' => $t->status,
                    'due_on' => $t->due_on?->toDateString(),
                    'completed_at' => $t->completed_at?->toDateString(),
                    'request' => $t->clientRequest ? ['uuid' => $t->clientRequest->uuid, 'number' => $t->clientRequest->number] : null,
                ])->values(),
            ]),
            'statuses' => DevTask::STATUSES,
        ]);
    }
}
