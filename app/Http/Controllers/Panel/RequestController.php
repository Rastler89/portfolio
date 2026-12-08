<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\ClientRequest;
use App\Models\DevProject;
use App\Models\DevTask;
use App\Services\Portal\PortalNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Bandeja de solicitudes de los clientes. Cada solicitud se revisa, se
 * asigna a un proyecto y se divide en tareas del kanban.
 */
class RequestController extends Controller
{
    public function __construct(private readonly PortalNotifier $notifier) {}

    public function index(Request $request): Response
    {
        $status = $request->string('status')->toString() ?: 'open';

        $requests = ClientRequest::query()
            ->with(['client:id,name', 'project:id,code,name'])
            ->withCount(['tasks', 'tasks as done_tasks_count' => fn ($q) => $q->where('status', 'done')])
            ->when($status === 'open', fn ($q) => $q->whereIn('status', ['new', 'reviewing', 'accepted']))
            ->when($status !== 'open' && $status !== 'all', fn ($q) => $q->where('status', $status))
            ->orderByRaw("status = 'new' desc")
            ->latest()
            ->get();

        return Inertia::render('Panel/Requests/Index', [
            'requests' => $requests->map(fn (ClientRequest $r) => [
                ...$r->only(['id', 'number', 'title', 'status', 'priority']),
                'client' => $r->client?->name,
                'project' => $r->project ? "{$r->project->code} · {$r->project->name}" : null,
                'desired_due_on' => $r->desired_due_on?->toDateString(),
                'created_at' => $r->created_at->toIso8601String(),
                'tasks' => ['done' => $r->done_tasks_count, 'total' => $r->tasks_count],
            ]),
            'filter' => $status,
            'statuses' => ClientRequest::STATUSES,
            'priorities' => ClientRequest::PRIORITIES,
            'counts' => ClientRequest::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
        ]);
    }

    public function show(ClientRequest $clientRequest): Response
    {
        $clientRequest->load(['client:id,name', 'author:id,name,email', 'project:id,code,name', 'tasks', 'comments.clientUser:id,name']);

        return Inertia::render('Panel/Requests/Show', [
            'request' => [
                ...$clientRequest->only(['id', 'number', 'title', 'description', 'status', 'priority', 'dev_project_id']),
                'client' => $clientRequest->client?->only(['id', 'name']),
                'author' => $clientRequest->author?->only(['name', 'email']),
                'desired_due_on' => $clientRequest->desired_due_on?->toDateString(),
                'created_at' => $clientRequest->created_at->toIso8601String(),
                'tasks' => $clientRequest->tasks->map(fn (DevTask $t) => [
                    ...$t->only(['id', 'title', 'status', 'type', 'priority', 'estimate_minutes', 'is_client_visible']),
                ]),
                'comments' => $clientRequest->comments->map->toThread(),
            ],
            'projects' => DevProject::where('client_id', $clientRequest->client_id)
                ->whereNotIn('status', ['completed', 'cancelled'])->orderBy('name')->get(['id', 'code', 'name']),
            'statuses' => ClientRequest::STATUSES,
            'priorities' => ClientRequest::PRIORITIES,
            'task_statuses' => DevTask::STATUSES,
            'task_types' => DevTask::TYPES,
            'task_priorities' => DevTask::PRIORITIES,
        ]);
    }

    /**
     * Cambiar estado o proyecto de la solicitud.
     */
    public function update(Request $request, ClientRequest $clientRequest): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['sometimes', Rule::in(array_keys(ClientRequest::STATUSES))],
            'dev_project_id' => ['sometimes', 'nullable', Rule::exists('dev_projects', 'id')->where('client_id', $clientRequest->client_id)],
        ]);

        if (array_key_exists('dev_project_id', $data)) {
            $clientRequest->update(['dev_project_id' => $data['dev_project_id']]);
        }

        if (isset($data['status']) && $data['status'] !== $clientRequest->status) {
            $clientRequest->setStatus($data['status']);
            $this->notifier->staffUpdate($clientRequest, 'La solicitud ha pasado a «'.ClientRequest::STATUSES[$data['status']].'»');
        }

        return back()->with('success', 'Solicitud actualizada.');
    }

    public function comment(Request $request, ClientRequest $clientRequest): RedirectResponse
    {
        $data = $request->validate(['body' => ['required', 'string', 'max:5000']], [], ['body' => 'mensaje']);

        $clientRequest->comments()->create(['user_id' => $request->user()->id, 'body' => $data['body']]);
        $clientRequest->touch();

        if ($clientRequest->status === 'new') {
            $clientRequest->setStatus('reviewing');
        }

        $this->notifier->staffUpdate($clientRequest, 'Tienes una respuesta nueva');

        return back()->with('success', 'Respuesta enviada al cliente.');
    }

    /**
     * Crear una tarea del kanban a partir de la solicitud. La solicitud pasa
     * a «En curso» y se completa sola cuando todas sus tareas están hechas.
     */
    public function storeTask(Request $request, ClientRequest $clientRequest): RedirectResponse
    {
        $data = $request->validate([
            'dev_project_id' => ['required', Rule::exists('dev_projects', 'id')->where('client_id', $clientRequest->client_id)],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:10000'],
            'type' => ['required', Rule::in(array_keys(DevTask::TYPES))],
            'priority' => ['required', Rule::in(array_keys(DevTask::PRIORITIES))],
            'estimate_minutes' => ['nullable', 'integer', 'min:0'],
            'due_on' => ['nullable', 'date'],
            'is_client_visible' => ['boolean'],
        ], [], ['title' => 'título', 'dev_project_id' => 'proyecto']);

        DB::transaction(function () use ($clientRequest, $data) {
            $clientRequest->dev_project_id ??= $data['dev_project_id'];
            $clientRequest->save();

            DevTask::create([
                ...$data,
                'client_request_id' => $clientRequest->id,
                'status' => 'todo',
                'is_billable' => true,
                'is_client_visible' => $data['is_client_visible'] ?? true,
                'sort_order' => (int) DevTask::where('dev_project_id', $data['dev_project_id'])->where('status', 'todo')->max('sort_order') + 1,
            ]);
        });

        return back()->with('success', 'Tarea creada en el kanban.');
    }
}
