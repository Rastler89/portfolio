<?php

namespace App\Services\Print;

use App\Models\SiteSetting;

/**
 * Parámetros de la calculadora (se editan desde la propia calculadora).
 */
final class PrintSettings
{
    public const DEFAULTS = [
        'electricity_kwh_price' => 0.35,
        'error_rate' => 5,
        'profit_multiplier' => 3,
        'consumables_markup' => 30,
        'tax_rate' => 0,
    ];

    /** @return array{electricity_kwh_price: float, error_rate: float, profit_multiplier: float, consumables_markup: float, tax_rate: float} */
    public static function get(): array
    {
        $values = [...self::DEFAULTS, ...(SiteSetting::get('print_settings') ?? [])];

        return array_map('floatval', array_intersect_key($values, self::DEFAULTS));
    }

    /** @param  array<string, mixed>  $values */
    public static function save(array $values): void
    {
        SiteSetting::updateOrCreate(['key' => 'print_settings'], ['value' => [...self::get(), ...array_intersect_key($values, self::DEFAULTS)]]);
    }
}
