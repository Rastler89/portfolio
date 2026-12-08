<?php

namespace App\Http\Controllers\Panel;

use App\Models\Client;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * @extends ResourceController<Client>
 */
class ClientController extends ResourceController
{
    protected function model(): string
    {
        return Client::class;
    }

    protected function routeName(): string
    {
        return 'panel.clients';
    }

    protected function labels(): array
    {
        return ['plural' => 'Clientes y submarcas', 'singular' => 'cliente', 'new' => 'Nuevo cliente', 'created' => 'Cliente creado.', 'description' => 'Clientes externos y tus submarcas propias, con sus proyectos web y de impresión.'];
    }

    protected function query(): Builder
    {
        return Client::query()->withCount(['printOrders', 'devProjects', 'portalUsers'])
            ->orderByRaw("type = 'brand' desc")->orderBy('name');
    }

    protected function columns(): array
    {
        return [
            ['key' => 'name', 'label' => 'Cliente', 'type' => 'title'],
            ['key' => 'kind', 'label' => 'Tipo'],
            ['key' => 'tax_id', 'label' => 'NIF'],
            ['key' => 'email', 'label' => 'Email'],
            ['key' => 'phone', 'label' => 'Teléfono'],
            ['key' => 'work', 'label' => 'Trabajos'],
            ['key' => 'portal', 'label' => 'Portal', 'type' => 'link_label'],
        ];
    }

    protected function row(Model $record): array
    {
        return [
            ...$record->only(['name', 'tax_id', 'email', 'phone']),
            'kind' => Client::TYPES[$record->type] ?? $record->type,
            'portal' => [
                'href' => route('panel.clients.portal', $record->id, false),
                'label' => $record->portal_users_count ? "{$record->portal_users_count} con acceso" : 'Dar acceso',
            ],
            'work' => trim(($record->print_orders_count ? "{$record->print_orders_count} pedidos 3D " : '').($record->dev_projects_count ? "{$record->dev_projects_count} webs" : '')),
        ];
    }

    protected function deletable(Model $record): bool
    {
        return ! $record->printOrders()->exists();
    }

    protected function form(?Model $record): array
    {
        return [
            ['title' => 'Cliente', 'fields' => [
                ['name' => 'name', 'label' => 'Nombre', 'type' => 'text', 'required' => true, 'hint' => 'Como lo llamas tú (persona, empresa o submarca).'],
                ['name' => 'type', 'label' => 'Tipo', 'type' => 'select', 'options' => [
                    ['value' => 'individual', 'label' => 'Particular'], ['value' => 'company', 'label' => 'Empresa o autónomo'], ['value' => 'brand', 'label' => 'Submarca de Rastler (propia)'],
                ]],
                ['name' => 'email', 'label' => 'Email', 'type' => 'email'],
                ['name' => 'phone', 'label' => 'Teléfono', 'type' => 'text'],
                ['name' => 'notes', 'label' => 'Notas', 'type' => 'textarea', 'rows' => 3],
            ]],
            ['title' => 'Datos de facturación', 'side' => true, 'fields' => [
                ['name' => 'legal_name', 'label' => 'Razón social', 'type' => 'text'],
                ['name' => 'tax_id', 'label' => 'NIF / CIF', 'type' => 'text'],
                ['name' => 'address_line', 'label' => 'Dirección', 'type' => 'text'],
                ['name' => 'postal_code', 'label' => 'Código postal', 'type' => 'text'],
                ['name' => 'city', 'label' => 'Ciudad', 'type' => 'text'],
                ['name' => 'province', 'label' => 'Provincia', 'type' => 'text'],
                ['name' => 'country', 'label' => 'País (código)', 'type' => 'text', 'max' => 2],
            ]],
        ];
    }

    protected function values(?Model $record): array
    {
        $fields = ['name', 'type', 'email', 'phone', 'notes', 'legal_name', 'tax_id', 'address_line', 'postal_code', 'city', 'province', 'country'];

        return $record
            ? collect($record->only($fields))->map(fn ($v) => $v ?? '')->all()
            : [...array_fill_keys($fields, ''), 'type' => 'individual', 'country' => 'ES'];
    }

    protected function rules(?Model $record): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'in:individual,company,brand'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'legal_name' => ['nullable', 'string', 'max:255'],
            'tax_id' => ['nullable', 'string', 'max:20'],
            'address_line' => ['nullable', 'string', 'max:255'],
            'postal_code' => ['nullable', 'string', 'max:10'],
            'city' => ['nullable', 'string', 'max:100'],
            'province' => ['nullable', 'string', 'max:100'],
            'country' => ['nullable', 'string', 'size:2'],
        ];
    }

    protected function persist(Model $record, array $data): void
    {
        $record->fill([...$data, 'country' => strtoupper($data['country'] ?? 'ES')])->save();
    }
}
