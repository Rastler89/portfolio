/**
 * Réplica en el navegador de App\Services\Print\CostCalculator, para ver el
 * precio en vivo mientras se escribe. El servidor vuelve a calcularlo al guardar.
 */
export type PrintSettings = {
    electricity_kwh_price: number;
    error_rate: number;
    profit_multiplier: number;
    consumables_markup: number;
    tax_rate: number;
};

export type PrinterOption = { id: number; name: string; power_watts: number; wear_per_hour: number };
export type MaterialOption = { id: number; name: string; type: string; color_hex: string | null; cost_per_kg: number; stock_grams: number };

export type CostBreakdown = {
    material: number;
    electricity: number;
    wear: number;
    error: number;
    consumables: number;
    unit_cost: number;
    unit_price: number;
};

const r2 = (n: number) => Math.round(n * 100) / 100;

export function unitCost(
    printer: PrinterOption | undefined,
    material: MaterialOption | undefined,
    printMinutes: number,
    grams: number,
    consumables: number,
    s: PrintSettings,
): CostBreakdown {
    const hours = printMinutes / 60;
    const materialCost = (grams / 1000) * (material?.cost_per_kg ?? 0);
    const electricity = ((printer?.power_watts ?? 0) * hours * s.electricity_kwh_price) / 1000;
    const wear = (printer?.wear_per_hour ?? 0) * hours;
    const error = (materialCost + electricity + wear) * (s.error_rate / 100);
    const consumablesCost = consumables * (1 + s.consumables_markup / 100);
    const cost = materialCost + electricity + wear + error + consumablesCost;

    return {
        material: r2(materialCost),
        electricity: r2(electricity),
        wear: r2(wear),
        error: r2(error),
        consumables: r2(consumablesCost),
        unit_cost: r2(cost),
        unit_price: r2(cost * s.profit_multiplier),
    };
}
