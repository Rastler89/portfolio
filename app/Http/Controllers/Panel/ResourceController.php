<?php

namespace App\Http\Controllers\Panel;

use App\Enums\ContentStatus;
use App\Http\Controllers\Controller;
use App\Models\Media;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/**
 * CRUD genérico del panel. Cada subclase describe su modelo con:
 * - columns()/row(): qué se ve en el listado
 * - form(): las tarjetas y campos del formulario (los pinta Panel/Crud/Form)
 * - rules(): la validación
 * - persist(): cómo se guardan los datos validados
 *
 * Tipos de campo que entiende el formulario: text, textarea, email, url,
 * number, checkbox, select, icon, month, image, lines, tags, richtext, repeater.
 *
 * @template TModel of Model
 */
abstract class ResourceController extends Controller
{
    /** @return class-string<TModel> */
    abstract protected function model(): string;

    /** Prefijo de las rutas con nombre, p. ej. "panel.services". */
    abstract protected function routeName(): string;

    /**
     * @return array{plural: string, singular: string, new: string, created?: string, description?: string}
     */
    abstract protected function labels(): array;

    /**
     * @return array<int, array{key: string, label: string, type?: string}>
     */
    abstract protected function columns(): array;

    /**
     * @param  TModel  $record
     * @return array<string, mixed>
     */
    abstract protected function row(Model $record): array;

    /**
     * @param  TModel|null  $record
     * @return array<int, array{title: string, side?: bool, fields: array<int, array<string, mixed>>}>
     */
    abstract protected function form(?Model $record): array;

    /**
     * @param  TModel|null  $record
     * @return array<string, mixed>
     */
    abstract protected function rules(?Model $record): array;

    /**
     * Valores del formulario para un registro (o los iniciales si es nuevo).
     *
     * @param  TModel|null  $record
     * @return array<string, mixed>
     */
    abstract protected function values(?Model $record): array;

    /**
     * @param  TModel  $record
     * @param  array<string, mixed>  $data
     */
    protected function persist(Model $record, array $data): void
    {
        $record->fill($data)->save();
    }

    /**
     * Botones extra en la cabecera del listado.
     *
     * @return list<array{label: string, href: string, method?: string}>
     */
    protected function actions(): array
    {
        return [];
    }

    /** @return Builder<TModel> */
    protected function query(): Builder
    {
        return $this->model()::query()->orderBy('sort_order')->orderBy('id');
    }

    /** @param  TModel  $record */
    protected function title(Model $record): string
    {
        return (string) ($record->title ?? $record->name ?? $record->label ?? "#{$record->getKey()}");
    }

    /** @param  TModel  $record */
    protected function publicUrl(Model $record): ?string
    {
        return null;
    }

    /** @param  TModel  $record */
    protected function deletable(Model $record): bool
    {
        return true;
    }

    /**
     * Mensajes y nombres de campo en castellano para la validación.
     *
     * @return array<string, string>
     */
    protected function attributes(): array
    {
        $names = [];

        foreach ($this->form(null) as $card) {
            foreach ($card['fields'] as $field) {
                $names[$field['name']] = mb_strtolower($field['label']);
            }
        }

        return $names;
    }

    /**
     * Para que el formulario pueda preparar los datos antes de validar
     * (p. ej. generar el slug desde el título).
     *
     * @param  TModel|null  $record
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    protected function prepare(?Model $record, array $input): array
    {
        return $input;
    }

    public function index(): Response
    {
        return Inertia::render('Panel/Crud/Index', [
            'labels' => $this->labels(),
            'columns' => $this->columns(),
            'rows' => $this->query()->get()->map(fn (Model $record) => [
                'id' => $record->getKey(),
                'edit_url' => route($this->routeName().'.edit', $record->getKey(), false),
                ...$this->row($record),
            ]),
            'create_url' => route($this->routeName().'.create', absolute: false),
            'actions' => $this->actions(),
        ]);
    }

    public function create(): Response
    {
        return $this->renderForm(null);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request, null);
        $class = $this->model();
        $record = new $class;

        DB::transaction(fn () => $this->persist($record, $data));

        return to_route($this->routeName().'.edit', $record->getKey())
            ->with('success', $this->labels()['created'] ?? 'Creado.');
    }

    public function edit(string $record): Response
    {
        return $this->renderForm($this->find($record));
    }

    public function update(Request $request, string $record): RedirectResponse
    {
        $model = $this->find($record);
        $data = $this->validated($request, $model);

        DB::transaction(fn () => $this->persist($model, $data));

        return back()->with('success', 'Cambios guardados.');
    }

    public function destroy(string $record): RedirectResponse
    {
        $model = $this->find($record);

        if (! $this->deletable($model)) {
            return back()->with('error', 'Esto no se puede borrar.');
        }

        $model->delete();

        return to_route($this->routeName().'.index')->with('success', "«{$this->title($model)}» borrado.");
    }

    /** @return TModel */
    protected function find(string $id): Model
    {
        return $this->model()::query()->findOrFail($id);
    }

    /**
     * @param  TModel|null  $record
     * @return array<string, mixed>
     */
    protected function validated(Request $request, ?Model $record): array
    {
        $request->merge($this->prepare($record, $request->all()));

        return $request->validate($this->rules($record), [], $this->attributes());
    }

    /** @param  TModel|null  $record */
    protected function renderForm(?Model $record): Response
    {
        return Inertia::render('Panel/Crud/Form', [
            'labels' => $this->labels(),
            'title' => $record ? $this->title($record) : $this->labels()['new'],
            'cards' => $this->form($record),
            'values' => $this->values($record),
            'action' => $record
                ? route($this->routeName().'.update', $record->getKey(), false)
                : route($this->routeName().'.store', absolute: false),
            'method' => $record ? 'put' : 'post',
            'index_url' => route($this->routeName().'.index', absolute: false),
            'delete_url' => $record && $this->deletable($record)
                ? route($this->routeName().'.destroy', $record->getKey(), false)
                : null,
            'public_url' => $record ? $this->publicUrl($record) : null,
        ]);
    }

    /**
     * Campo de estado de publicación, común a casi todo el contenido.
     *
     * @return array<string, mixed>
     */
    protected function statusField(): array
    {
        return [
            'name' => 'status', 'label' => 'Estado', 'type' => 'select',
            'options' => [
                ['value' => ContentStatus::Draft->value, 'label' => 'Borrador (no se ve en la web)'],
                ['value' => ContentStatus::Published->value, 'label' => 'Publicado'],
                ['value' => ContentStatus::Archived->value, 'label' => 'Archivado'],
            ],
        ];
    }

    /** @return array<string, mixed> */
    protected function sortField(): array
    {
        return ['name' => 'sort_order', 'label' => 'Orden', 'type' => 'number', 'hint' => 'Menor número, más arriba.'];
    }

    /**
     * Valor de un campo de imagen para el formulario.
     *
     * @return array{id: int, url: string}|null
     */
    protected function imageValue(?Media $media): ?array
    {
        return $media ? ['id' => $media->id, 'url' => $media->url()] : null;
    }
}
