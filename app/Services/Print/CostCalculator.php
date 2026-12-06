<?php

namespace App\Services\Print;

use App\Models\Material;
use App\Models\Printer;

/**
 * Coste de una pieza impresa. Misma fórmula que la calculadora de la web
 * de ejemplo (y que resources/js/lib/print-cost.ts, que la replica en vivo):
 *
 *   material   = gramos / 1000 × €/kg
 *   luz        = vatios × horas × €/kWh / 1000
 *   desgaste   = (precio impresora + repuestos) / vida útil × horas
 *   error      = (material + luz + desgaste) × % error
 *   insumos    = insumos × (1 + % recargo)
 *   coste      = material + luz + desgaste + error + insumos
 *   precio     = coste × multiplicador de ganancia
 *
 * Todo por unidad; la cantidad multiplica al final.
 */
final class CostCalculator
{
    /**
     * @param  array{electricity_kwh_price: float, error_rate: float, profit_multiplier: float, consumables_markup: float}  $settings
     * @return array{material: float, electricity: float, wear: float, error: float, consumables: float, unit_cost: float, unit_price: float}
     */
    public static function unit(?Printer $printer, ?Material $material, int $printMinutes, float $grams, float $consumables, array $settings): array
    {
        $hours = $printMinutes / 60;

        $materialCost = ($grams / 1000) * (float) ($material?->cost_per_kg ?? 0);
        $electricity = (($printer?->power_watts ?? 0) * $hours * $settings['electricity_kwh_price']) / 1000;
        $wear = ($printer?->wearPerHour() ?? 0) * $hours;
        $error = ($materialCost + $electricity + $wear) * ($settings['error_rate'] / 100);
        $consumablesCost = $consumables * (1 + $settings['consumables_markup'] / 100);
        $cost = $materialCost + $electricity + $wear + $error + $consumablesCost;

        return [
            'material' => round($materialCost, 2),
            'electricity' => round($electricity, 2),
            'wear' => round($wear, 2),
            'error' => round($error, 2),
            'consumables' => round($consumablesCost, 2),
            'unit_cost' => round($cost, 2),
            'unit_price' => round($cost * $settings['profit_multiplier'], 2),
        ];
    }
}
