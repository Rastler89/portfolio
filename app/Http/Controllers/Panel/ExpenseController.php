<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Panel\Concerns\SelectOptions;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

/**
 * Gastos de todas las áreas. El total se calcula desde la base y el IVA.
 *
 * @extends ResourceController<Expense>
 */
class ExpenseController extends ResourceController
{
    use SelectOptions;

    protected function model(): string
    {
        return Expense::class;
    }

    protected function routeName(): string
    {
        return 'panel.expenses';
    }

    protected function labels(): array
    {
        return ['plural' => 'Gastos', 'singular' => 'gasto', 'new' => 'Nuevo gasto', 'created' => 'Gasto registrado.', 'description' => 'Filamento, repuestos, hosting… de todas las áreas. Los verá la gestoría.'];
    }

    protected function query(): Builder
    {
        $query = Expense::query()->with('category')->orderByDesc('expense_date')->orderByDesc('id');

        if ($area = request('area')) {
            $query->where('area', $area);
        }

        return $query;
    }

    protected function title(Model $record): string
    {
        return $record->description;
    }

    protected function columns(): array
    {
        return [
            ['key' => 'expense_date', 'label' => 'Fecha', 'type' => 'date'],
            ['key' => 'description', 'label' => 'Concepto', 'type' => 'title'],
            ['key' => 'category', 'label' => 'Categoría'],
            ['key' => 'area', 'label' => 'Área'],
            ['key' => 'total', 'label' => 'Total', 'type' => 'money'],
        ];
    }

    protected function row(Model $record): array
    {
        return [
            'expense_date' => $record->expense_date->toDateString(),
            'description' => $record->description,
            'category' => $record->category?->name,
            'area' => Expense::AREAS[$record->area] ?? $record->area,
            'total' => (float) $record->total,
        ];
    }

    protected function form(?Model $record): array
    {
        $categories = ExpenseCategory::where('is_active', true)->orderBy('name')->pluck('name', 'id')->all();

        return [
            ['title' => 'Gasto', 'fields' => [
                ['name' => 'description', 'label' => 'Concepto', 'type' => 'text', 'required' => true, 'hint' => 'P. ej. 1 kg de PLA negro.'],
                ['name' => 'expense_date', 'label' => 'Fecha', 'type' => 'date', 'required' => true],
                ['name' => 'area', 'label' => 'Área', 'type' => 'select', 'options' => $this->options(Expense::AREAS)],
                ['name' => 'expense_category_id', 'label' => 'Categoría', 'type' => 'select', 'options' => $this->options($categories)],
                ['name' => 'base_amount', 'label' => 'Base imponible (€)', 'type' => 'number', 'step' => '0.01', 'hint' => 'Sin IVA. Si el ticket no lo desglosa, pon el total y 0 % de IVA.'],
                ['name' => 'tax_rate', 'label' => 'IVA (%)', 'type' => 'select', 'options' => $this->options(['21' => '21 %', '10' => '10 %', '4' => '4 %', '0' => '0 %'])],
                ['name' => 'supplier_invoice_number', 'label' => 'Nº de factura del proveedor', 'type' => 'text'],
                ['name' => 'notes', 'label' => 'Notas', 'type' => 'textarea', 'rows' => 2],
            ]],
            ['title' => 'Pago', 'side' => true, 'fields' => [
                ['name' => 'payment_method', 'label' => 'Forma de pago', 'type' => 'select', 'options' => $this->options(Expense::PAYMENT_METHODS, 'Sin indicar')],
                ['name' => 'is_deductible', 'label' => 'Deducible', 'type' => 'checkbox'],
            ]],
            ['title' => 'Ticket o factura', 'side' => true, 'fields' => [['name' => 'attachment', 'label' => 'Foto del ticket', 'type' => 'image']]],
        ];
    }

    protected function values(?Model $record): array
    {
        if (! $record) {
            return [
                'description' => '', 'expense_date' => now()->toDateString(), 'area' => request('area', 'print3d'),
                'expense_category_id' => (string) ExpenseCategory::where('slug', 'filamento')->value('id'),
                'base_amount' => null, 'tax_rate' => '21', 'supplier_invoice_number' => '', 'notes' => '',
                'payment_method' => 'card', 'is_deductible' => true, 'attachment' => null,
            ];
        }

        return [
            ...collect($record->only(['description', 'area', 'supplier_invoice_number', 'notes', 'payment_method', 'is_deductible']))->map(fn ($v) => $v ?? '')->all(),
            'expense_date' => $record->expense_date->toDateString(),
            'expense_category_id' => (string) $record->expense_category_id,
            'base_amount' => (float) $record->base_amount,
            'tax_rate' => (string) (int) $record->tax_rate,
            'attachment' => $this->imageValue($record->attachment),
        ];
    }

    protected function rules(?Model $record): array
    {
        return [
            'description' => ['required', 'string', 'max:255'],
            'expense_date' => ['required', 'date'],
            'area' => ['required', Rule::in(array_keys(Expense::AREAS))],
            'expense_category_id' => ['required', 'exists:expense_categories,id'],
            'base_amount' => ['required', 'numeric', 'min:0'],
            'tax_rate' => ['required', 'numeric', 'in:0,4,10,21'],
            'supplier_invoice_number' => ['nullable', 'string', 'max:50'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'payment_method' => ['nullable', Rule::in(array_keys(Expense::PAYMENT_METHODS))],
            'is_deductible' => ['boolean'],
            'attachment' => ['nullable', 'integer', 'exists:media,id'],
        ];
    }

    protected function persist(Model $record, array $data): void
    {
        $base = round((float) $data['base_amount'], 2);
        $tax = round($base * (float) $data['tax_rate'] / 100, 2);

        $record->fill([
            ...collect($data)->except('attachment')->all(),
            'attachment_media_id' => $data['attachment'] ?? null,
            'base_amount' => $base,
            'tax_amount' => $tax,
            'total' => $base + $tax,
            'paid_at' => $data['expense_date'],
        ])->save();
    }
}
