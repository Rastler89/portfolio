<?php

namespace App\Http\Controllers\Panel\Print;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Models\Material;
use App\Models\PrintOrder;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Resumen del negocio de impresión: caja, márgenes, pedidos en marcha,
 * stock y evolución de los últimos 12 meses.
 */
class DashboardController extends Controller
{
    public function __invoke(): Response
    {
        $paid = PrintOrder::where('billing_status', 'paid');
        $income = (float) (clone $paid)->sum('total');
        $cost = (float) (clone $paid)->sum('estimated_cost');
        $expenses = (float) Expense::where('area', 'print3d')->sum('total');
        $pending = (float) PrintOrder::where('billing_status', 'pending')->whereNotIn('status', ['quote', 'cancelled'])->sum('total');

        $months = collect(range(11, 0))->map(fn ($i) => now()->startOfMonth()->subMonths($i));
        $from = $months->first()->toDateString();

        $incomeByMonth = PrintOrder::where('billing_status', 'paid')->where('paid_at', '>=', $from)->get(['paid_at', 'total'])
            ->groupBy(fn ($o) => $o->paid_at->format('Y-m'))->map->sum('total');
        $expensesByMonth = Expense::where('area', 'print3d')->where('expense_date', '>=', $from)->get(['expense_date', 'total'])
            ->groupBy(fn ($e) => $e->expense_date->format('Y-m'))->map->sum('total');

        return Inertia::render('Panel/Print/Dashboard', [
            'totals' => [
                'income' => round($income, 2),
                'expenses' => round($expenses, 2),
                'profit' => round($income - $expenses, 2),
                'pending' => round($pending, 2),
                'margin' => round($income - $cost, 2),
                'filament_kg' => round(Material::where('is_active', true)->sum('stock_grams') / 1000, 2),
            ],
            'pipeline' => collect(PrintOrder::STATUSES)->except(['delivered', 'cancelled'])->map(fn ($label, $status) => [
                'status' => $status,
                'label' => $label,
                'count' => PrintOrder::where('status', $status)->count(),
            ])->values(),
            'upcoming' => PrintOrder::with('client:id,name')->whereIn('status', ['confirmed', 'in_production', 'ready'])
                ->orderByRaw('due_on is null')->orderBy('due_on')->limit(8)->get()
                ->map(fn (PrintOrder $o) => [
                    'id' => $o->id, 'number' => $o->number, 'title' => $o->title, 'client' => $o->client?->name,
                    'status' => PrintOrder::STATUSES[$o->status], 'due_on' => $o->due_on?->toDateString(), 'total' => (float) $o->total,
                ]),
            'low_stock' => Material::where('is_active', true)->whereRaw('stock_grams < initial_grams * 0.2')
                ->orderBy('stock_grams')->get(['id', 'name', 'color_hex', 'stock_grams']),
            'monthly' => $months->map(fn (Carbon $m) => [
                'month' => $m->translatedFormat('M y'),
                'income' => round((float) ($incomeByMonth[$m->format('Y-m')] ?? 0), 2),
                'expenses' => round((float) ($expensesByMonth[$m->format('Y-m')] ?? 0), 2),
            ]),
        ]);
    }
}
