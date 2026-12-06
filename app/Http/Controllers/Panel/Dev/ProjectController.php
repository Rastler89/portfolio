<?php

namespace App\Http\Controllers\Panel\Dev;

use App\Http\Controllers\Panel\Concerns\SelectOptions;
use App\Http\Controllers\Panel\ResourceController;
use App\Models\DevProject;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * @extends ResourceController<DevProject>
 */
class ProjectController extends ResourceController
{
    use SelectOptions;

    protected function model(): string
    {
        return DevProject::class;
    }

    protected function routeName(): string
    {
        return 'panel.dev.projects';
    }

    protected function labels(): array
    {
        return ['plural' => 'Proyectos web', 'singular' => 'proyecto', 'new' => 'Nuevo proyecto', 'created' => 'Proyecto creado.', 'description' => 'Webs y aplicaciones, de clientes o propias, con sus tareas y horas.'];
    }

    protected function query(): Builder
    {
        return DevProject::query()->with('client')->withCount(['tasks as open_tasks_count' => fn ($q) => $q->where('status', '!=', 'done')])
            ->withSum('timeEntries as minutes_sum', 'minutes')
            ->orderByRaw("case status when 'in_progress' then 0 when 'planning' then 1 when 'lead' then 2 when 'on_hold' then 3 else 4 end")
            ->orderBy('name');
    }

    protected function title(Model $record): string
    {
        return "{$record->code} · {$record->name}";
    }

    protected function publicUrl(Model $record): ?string
    {
        return "/panel/dev/tasks?project={$record->id}";
    }

    protected function columns(): array
    {
        return [
            ['key' => 'name', 'label' => 'Proyecto', 'type' => 'title'],
            ['key' => 'client', 'label' => 'Cliente'],
            ['key' => 'status_label', 'label' => 'Estado'],
            ['key' => 'tasks', 'label' => 'Tareas abiertas'],
            ['key' => 'hours', 'label' => 'Horas'],
            ['key' => 'board', 'label' => '', 'type' => 'link_label'],
        ];
    }

    protected function row(Model $record): array
    {
        return [
            'name' => $record->name,
            'client' => $record->client?->name ?? 'Propio',
            'status_label' => DevProject::STATUSES[$record->status] ?? $record->status,
            'tasks' => $record->open_tasks_count,
            'hours' => number_format(((int) $record->minutes_sum) / 60, 1, ',', '.').' h',
            'board' => ['href' => "/panel/dev/tasks?project={$record->id}", 'label' => 'Ver tareas'],
        ];
    }

    protected function form(?Model $record): array
    {
        return [
            ['title' => 'Proyecto', 'fields' => [
                ['name' => 'name', 'label' => 'Nombre', 'type' => 'text', 'required' => true],
                ['name' => 'client_id', 'label' => 'Cliente', 'type' => 'select', 'options' => $this->clientOptions(), 'hint' => 'Vacío = proyecto propio.'],
                ['name' => 'description', 'label' => 'Descripción', 'type' => 'textarea', 'rows' => 4],
                ['name' => 'notes', 'label' => 'Notas', 'type' => 'textarea', 'rows' => 3, 'hint' => 'Nunca contraseñas: van en un gestor de contraseñas.'],
            ]],
            ['title' => 'Enlaces', 'fields' => [
                ['name' => 'repository_url', 'label' => 'Repositorio', 'type' => 'url'],
                ['name' => 'production_url', 'label' => 'Producción', 'type' => 'url'],
                ['name' => 'staging_url', 'label' => 'Pruebas (staging)', 'type' => 'url'],
            ]],
            ['title' => 'Estado', 'side' => true, 'fields' => [
                ['name' => 'status', 'label' => 'Estado', 'type' => 'select', 'options' => $this->options(DevProject::STATUSES)],
                ['name' => 'started_on', 'label' => 'Inicio', 'type' => 'date'],
                ['name' => 'due_on', 'label' => 'Entrega prevista', 'type' => 'date'],
            ]],
            ['title' => 'Facturación', 'side' => true, 'fields' => [
                ['name' => 'billing_type', 'label' => 'Tipo', 'type' => 'select', 'options' => $this->options(DevProject::BILLING_TYPES)],
                ['name' => 'budget_amount', 'label' => 'Presupuesto (€)', 'type' => 'number', 'step' => '0.01'],
                ['name' => 'hourly_rate', 'label' => 'Precio por hora (€)', 'type' => 'number', 'step' => '0.01'],
            ]],
        ];
    }

    protected function values(?Model $record): array
    {
        if (! $record) {
            return ['name' => '', 'client_id' => '', 'description' => '', 'notes' => '', 'repository_url' => '', 'production_url' => '', 'staging_url' => '', 'status' => 'planning', 'started_on' => now()->toDateString(), 'due_on' => '', 'billing_type' => 'fixed', 'budget_amount' => null, 'hourly_rate' => null];
        }

        return [
            ...collect($record->only(['name', 'description', 'notes', 'repository_url', 'production_url', 'staging_url', 'status', 'billing_type']))->map(fn ($v) => $v ?? '')->all(),
            'client_id' => (string) ($record->client_id ?? ''),
            'started_on' => $record->started_on?->toDateString() ?? '',
            'due_on' => $record->due_on?->toDateString() ?? '',
            'budget_amount' => $record->budget_amount !== null ? (float) $record->budget_amount : null,
            'hourly_rate' => $record->hourly_rate !== null ? (float) $record->hourly_rate : null,
        ];
    }

    protected function rules(?Model $record): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'client_id' => ['nullable', 'exists:clients,id'],
            'description' => ['nullable', 'string', 'max:5000'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'repository_url' => ['nullable', 'url', 'max:255'],
            'production_url' => ['nullable', 'url', 'max:255'],
            'staging_url' => ['nullable', 'url', 'max:255'],
            'status' => ['required', Rule::in(array_keys(DevProject::STATUSES))],
            'started_on' => ['nullable', 'date'],
            'due_on' => ['nullable', 'date'],
            'billing_type' => ['required', Rule::in(array_keys(DevProject::BILLING_TYPES))],
            'budget_amount' => ['nullable', 'numeric', 'min:0'],
            'hourly_rate' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    protected function persist(Model $record, array $data): void
    {
        $record->fill($data);
        $record->code ??= DevProject::nextCode();

        if (! $record->exists || $record->isDirty('name')) {
            $base = Str::slug($data['name']) ?: 'proyecto';
            $slug = $base;
            for ($i = 2; DevProject::withTrashed()->where('slug', $slug)->whereKeyNot($record->getKey())->exists(); $i++) {
                $slug = "{$base}-{$i}";
            }
            $record->slug = $slug;
        }

        if ($record->status === 'completed' && ! $record->completed_on) {
            $record->completed_on = now();
        }

        $record->save();
    }
}
