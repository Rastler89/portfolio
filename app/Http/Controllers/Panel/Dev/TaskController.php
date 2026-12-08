<?php

namespace App\Http\Controllers\Panel\Dev;

use App\Http\Controllers\Controller;
use App\Models\DevProject;
use App\Models\DevTask;
use App\Models\DevTimeEntry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Tablero kanban de tareas, con cronómetro de horas por tarea.
 */
class TaskController extends Controller
{
    public function index(Request $request): Response
    {
        $projects = DevProject::whereNotIn('status', ['completed', 'cancelled'])->orderBy('name')->get(['id', 'code', 'name']);
        $projectId = $request->integer('project') ?: null;

        $tasks = DevTask::query()
            ->with('project:id,code,name', 'clientRequest:id,number')
            ->withSum('timeEntries as minutes_sum', 'minutes')
            ->when($projectId, fn ($q) => $q->where('dev_project_id', $projectId))
            ->when(! $projectId, fn ($q) => $q->whereHas('project', fn ($p) => $p->whereNotIn('status', ['completed', 'cancelled'])))
            ->where(fn ($q) => $q->where('status', '!=', 'done')->orWhere('completed_at', '>=', now()->subDays(14)))
            ->orderBy('sort_order')
            ->get()
            ->map(fn (DevTask $t) => $this->card($t));

        $running = DevTimeEntry::with('task:id,title', 'project:id,name')
            ->where('user_id', $request->user()->id)->whereNull('ended_at')->latest('started_at')->first();

        return Inertia::render('Panel/Dev/Tasks', [
            'tasks' => $tasks,
            'projects' => $projects,
            'project_id' => $projectId,
            'statuses' => DevTask::STATUSES,
            'types' => DevTask::TYPES,
            'priorities' => DevTask::PRIORITIES,
            'running' => $running ? [
                'id' => $running->id,
                'task_id' => $running->dev_task_id,
                'label' => $running->task?->title ?? $running->project->name,
                'started_at' => $running->started_at->toIso8601String(),
            ] : null,
            'week_minutes' => (int) DevTimeEntry::where('user_id', $request->user()->id)->where('started_at', '>=', now()->startOfWeek())->sum('minutes'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['sort_order'] = (int) DevTask::where('dev_project_id', $data['dev_project_id'])->where('status', $data['status'])->max('sort_order') + 1;

        DevTask::create($data);

        return back()->with('success', 'Tarea creada.');
    }

    public function update(Request $request, DevTask $task): RedirectResponse
    {
        $data = $this->validated($request);
        $this->applyCompletion($task, $data['status']);
        $task->update($data);

        return back()->with('success', 'Tarea guardada.');
    }

    /**
     * Arrastrar una tarjeta: nueva columna y nuevo orden de esa columna.
     */
    public function move(Request $request, DevTask $task): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(DevTask::STATUSES))],
            'order' => ['required', 'array'],
            'order.*' => ['integer'],
        ]);

        DB::transaction(function () use ($task, $data) {
            $this->applyCompletion($task, $data['status']);
            $task->update(['status' => $data['status']]);

            foreach ($data['order'] as $position => $id) {
                DevTask::whereKey($id)->update(['sort_order' => $position + 1]);
            }
        });

        return back();
    }

    public function destroy(DevTask $task): RedirectResponse
    {
        $task->delete();

        return back()->with('success', 'Tarea borrada.');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        return $request->validate([
            'dev_project_id' => ['required', 'exists:dev_projects,id'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:10000'],
            'type' => ['required', Rule::in(array_keys(DevTask::TYPES))],
            'status' => ['required', Rule::in(array_keys(DevTask::STATUSES))],
            'priority' => ['required', Rule::in(array_keys(DevTask::PRIORITIES))],
            'estimate_minutes' => ['nullable', 'integer', 'min:0'],
            'due_on' => ['nullable', 'date'],
            'is_billable' => ['boolean'],
            'is_client_visible' => ['boolean'],
            'external_url' => ['nullable', 'url', 'max:255'],
        ], [], ['title' => 'título', 'dev_project_id' => 'proyecto']);
    }

    private function applyCompletion(DevTask $task, string $status): void
    {
        if ($status === 'done' && $task->status !== 'done') {
            $task->completed_at = now();
        } elseif ($status !== 'done') {
            $task->completed_at = null;
        }
    }

    /** @return array<string, mixed> */
    private function card(DevTask $t): array
    {
        return [
            ...$t->only(['id', 'dev_project_id', 'title', 'description', 'type', 'status', 'priority', 'estimate_minutes', 'is_billable', 'is_client_visible', 'external_url', 'sort_order', 'client_request_id']),
            'due_on' => $t->due_on?->toDateString(),
            'project' => $t->project ? "{$t->project->code} · {$t->project->name}" : null,
            'minutes' => (int) $t->minutes_sum,
            'request_number' => $t->clientRequest?->number,
        ];
    }
}
