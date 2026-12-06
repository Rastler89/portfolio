<?php

namespace App\Http\Controllers\Panel;

use App\Enums\ContentStatus;
use App\Models\CmsExperience;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/**
 * @extends ResourceController<CmsExperience>
 */
class ExperienceController extends ResourceController
{
    protected function model(): string
    {
        return CmsExperience::class;
    }

    protected function routeName(): string
    {
        return 'panel.experiences';
    }

    protected function labels(): array
    {
        return ['plural' => 'Experiencia', 'singular' => 'puesto', 'new' => 'Nuevo puesto', 'created' => 'Puesto creado.', 'description' => 'La trayectoria de /about-me, de más reciente a más antiguo.'];
    }

    protected function query(): Builder
    {
        return CmsExperience::query()->orderByDesc('started_at');
    }

    protected function title(Model $record): string
    {
        return "{$record->role} · {$record->company}";
    }

    protected function columns(): array
    {
        return [
            ['key' => 'role', 'label' => 'Puesto', 'type' => 'title'],
            ['key' => 'company', 'label' => 'Empresa'],
            ['key' => 'period', 'label' => 'Periodo'],
            ['key' => 'status', 'label' => 'Estado', 'type' => 'status'],
        ];
    }

    protected function row(Model $record): array
    {
        return [
            'role' => $record->role,
            'company' => $record->company,
            'period' => $record->started_at->translatedFormat('M Y').' – '.($record->ended_at?->translatedFormat('M Y') ?? 'actualidad'),
            'status' => $record->status->value,
        ];
    }

    protected function form(?Model $record): array
    {
        return [
            ['title' => 'Puesto', 'fields' => [
                ['name' => 'role', 'label' => 'Puesto', 'type' => 'text', 'required' => true],
                ['name' => 'company', 'label' => 'Empresa', 'type' => 'text', 'required' => true],
                ['name' => 'description', 'label' => 'Descripción', 'type' => 'textarea', 'rows' => 4],
                ['name' => 'started_at', 'label' => 'Inicio', 'type' => 'month', 'required' => true],
                ['name' => 'ended_at', 'label' => 'Fin', 'type' => 'month', 'hint' => 'Vacío = puesto actual.'],
            ]],
            ['title' => 'Publicación', 'side' => true, 'fields' => [$this->statusField()]],
        ];
    }

    protected function values(?Model $record): array
    {
        return $record ? [
            ...$record->only(['role', 'company', 'description']),
            'started_at' => $record->started_at->format('Y-m'),
            'ended_at' => $record->ended_at?->format('Y-m') ?? '',
            'status' => $record->status->value,
        ] : ['role' => '', 'company' => '', 'description' => '', 'started_at' => now()->format('Y-m'), 'ended_at' => '', 'status' => ContentStatus::Published->value];
    }

    protected function rules(?Model $record): array
    {
        return [
            'role' => ['required', 'string', 'max:255'],
            'company' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'started_at' => ['required', 'date_format:Y-m'],
            'ended_at' => ['nullable', 'date_format:Y-m', 'after_or_equal:started_at'],
            'status' => ['required', Rule::enum(ContentStatus::class)],
        ];
    }

    protected function persist(Model $record, array $data): void
    {
        $record->fill([
            ...$data,
            'started_at' => Carbon::createFromFormat('Y-m-d', $data['started_at'].'-01'),
            'ended_at' => isset($data['ended_at']) ? Carbon::createFromFormat('Y-m-d', $data['ended_at'].'-01') : null,
        ])->save();
    }
}
