<?php

namespace App\Http\Controllers\Panel\Print;

use App\Http\Controllers\Controller;
use App\Services\Print\PrintSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Calculadora de costes y precio de venta. Desde aquí se crea el pedido
 * (presupuesto) con las piezas calculadas.
 */
class CalculatorController extends Controller
{
    use PrintData;

    public function show(): Response
    {
        return Inertia::render('Panel/Print/Calculator', $this->catalogs());
    }

    public function saveSettings(Request $request): RedirectResponse
    {
        PrintSettings::save($request->validate([
            'electricity_kwh_price' => ['required', 'numeric', 'min:0', 'max:5'],
            'error_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'profit_multiplier' => ['required', 'numeric', 'min:0', 'max:50'],
            'consumables_markup' => ['required', 'numeric', 'min:0', 'max:500'],
            'tax_rate' => ['required', 'numeric', 'in:0,4,10,21'],
        ]));

        return back()->with('success', 'Parámetros guardados.');
    }
}
