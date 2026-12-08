<?php

namespace App\Http\Controllers\Portal;

use App\Models\ClientRequest;
use App\Models\DevProject;
use App\Models\DevTask;
use App\Services\Portal\PortalNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Solicitudes de trabajo web. El cliente describe lo que necesita; Rastler
 * la revisa en el panel y la divide en tareas, que el cliente ve aquí.
 */
class RequestController extends PortalController
{
    public function __construct(private readonly PortalNotifier $notifier) {}

    public function index(Request $request): Response
    {
        return Inertia::render('Portal/Requests/Index', [
            'requests' => ClientRequest::where('client_id', $this->clientId($request))
                ->with('project:id,name')->withCount('tasks')->latest()->get()
                ->map(fn (ClientRequest $r) => self::summary($r)),
        ]);
    }

    public function create(Request $request): Response
    {
        return Inertia::render('Portal/Requests/Create', [
            'projects' => $this->projects($request),
            'priorities' => ClientRequest::PRIORITIES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:10000'],
            'dev_project_id' => ['nullable', Rule::exists('dev_projects', 'id')->where('client_id', $this->clientId($request))],
            'priority' => ['required', Rule::in(array_keys(ClientRequest::PRIORITIES))],
            'desired_due_on' => ['nullable', 'date', 'after_or_equal:today'],
        ], [], [
            'title' => 'título', 'description' => 'descripción', 'dev_project_id' => 'proyecto',
            'priority' => 'prioridad', 'desired_due_on' => 'fecha deseada',
        ]);

        $user = $this->user($request);
        $clientRequest = ClientRequest::create([...$data, 'client_id' => $user->client_id, 'client_user_id' => $user->id, 'status' => 'new']);

        $this->notifier->newRequest($clientRequest);

        return to_route('portal.requests.show', ['uuid' => $clientRequest->uuid])->with('success', "Solicitud {$clientRequest->number} enviada. La revisaremos pronto.");
    }

    public function show(Request $request, string $uuid): Response
    {
        $model = $this->find($request, $uuid)->load([
            'project:id,name', 'author:id,name',
            'tasks' => fn ($q) => $q->where('is_client_visible', true),
            'comments.clientUser:id,name',
        ]);

        return Inertia::render('Portal/Requests/Show', [
            'request' => [
                ...self::summary($model),
                'description' => $model->description,
                'author' => $model->author?->name,
                'tasks' => $model->tasks->map(fn (DevTask $t) => [
                    'id' => $t->id,
                    'title' => $t->title,
                    'status' => $t->status,
                    'status_label' => DevTask::STATUSES[$t->status] ?? $t->status,
                    'due_on' => $t->due_on?->toDateString(),
                ]),
                'comments' => $model->comments->map->toThread(),
            ],
        ]);
    }

    public function comment(Request $request, string $uuid): RedirectResponse
    {
        $model = $this->find($request, $uuid);
        $data = $request->validate(['body' => ['required', 'string', 'max:5000']], [], ['body' => 'mensaje']);

        $model->comments()->create(['client_user_id' => $this->user($request)->id, 'body' => $data['body']]);
        $model->touch();

        $this->notifier->clientComment($model);

        return back()->with('success', 'Mensaje enviado.');
    }

    private function find(Request $request, string $uuid): ClientRequest
    {
        return ClientRequest::where('client_id', $this->clientId($request))->where('uuid', $uuid)->firstOrFail();
    }

    /** @return list<array{id: int, name: string}> */
    private function projects(Request $request): array
    {
        return DevProject::where('client_id', $this->clientId($request))
            ->whereNotIn('status', ['completed', 'cancelled'])->orderBy('name')->get(['id', 'name'])
            ->map(fn (DevProject $p) => ['id' => $p->id, 'name' => $p->name])->all();
    }

    /** @return array<string, mixed> */
    public static function summary(ClientRequest $r): array
    {
        return [
            'uuid' => $r->uuid,
            'number' => $r->number,
            'title' => $r->title,
            'status' => $r->status,
            'status_label' => ClientRequest::STATUSES[$r->status] ?? $r->status,
            'priority' => ClientRequest::PRIORITIES[$r->priority] ?? $r->priority,
            'project' => $r->project?->name,
            'desired_due_on' => $r->desired_due_on?->toDateString(),
            'created_at' => $r->created_at->toDateString(),
            'tasks_count' => $r->tasks_count ?? null,
        ];
    }
}
