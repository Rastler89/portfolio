<?php

namespace App\Services\Print;

use App\Models\Material;
use App\Models\Printer;
use App\Models\PrintOrder;
use Illuminate\Support\Facades\DB;

/**
 * Guarda pedidos con sus líneas, recalcula importes y mueve el stock.
 */
final class OrderService
{
    /**
     * @param  array<string, mixed>  $data  cabecera validada
     * @param  list<array<string, mixed>>  $items  líneas validadas
     */
    public function save(PrintOrder $order, array $data, array $items): PrintOrder
    {
        return DB::transaction(function () use ($order, $data, $items) {
            $previousStatus = $order->exists ? $order->status : null;
            $settings = PrintSettings::get();

            $order->fill($data);
            $order->number ??= PrintOrder::nextNumber();
            $order->ordered_at ??= now();
            $order->save();

            $order->items()->delete();

            $subtotal = $tax = $cost = 0.0;
            $printers = Printer::findMany(array_filter(array_column($items, 'printer_id')))->keyBy('id');
            $materials = Material::findMany(array_filter(array_column($items, 'material_id')))->keyBy('id');

            foreach (array_values($items) as $i => $item) {
                $quantity = (float) ($item['quantity'] ?? 1);
                $unitPrice = (float) $item['unit_price'];
                $taxRate = (float) ($item['tax_rate'] ?? $settings['tax_rate']);
                $lineSubtotal = round($quantity * $unitPrice, 2);
                $lineTax = round($lineSubtotal * $taxRate / 100, 2);

                $unit = CostCalculator::unit(
                    isset($item['printer_id']) ? $printers->get($item['printer_id']) : null,
                    isset($item['material_id']) ? $materials->get($item['material_id']) : null,
                    (int) ($item['print_minutes'] ?? 0),
                    (float) ($item['grams_used'] ?? 0),
                    (float) ($item['consumables_cost'] ?? 0),
                    $settings,
                );

                $order->items()->create([
                    'print_project_id' => $item['print_project_id'] ?? null,
                    'description' => $item['description'],
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'tax_rate' => $taxRate,
                    'line_subtotal' => $lineSubtotal,
                    'line_tax' => $lineTax,
                    'line_total' => $lineSubtotal + $lineTax,
                    'material_id' => $item['material_id'] ?? null,
                    'grams_used' => $item['grams_used'] ?? null,
                    'print_minutes' => $item['print_minutes'] ?? null,
                    'printer_id' => $item['printer_id'] ?? null,
                    'consumables_cost' => $item['consumables_cost'] ?? 0,
                    'unit_cost' => $unit['unit_cost'],
                    'sort_order' => $i + 1,
                ]);

                $subtotal += $lineSubtotal;
                $tax += $lineTax;
                $cost += $unit['unit_cost'] * $quantity;
            }

            $order->forceFill([
                'subtotal' => round($subtotal, 2),
                'tax_total' => round($tax, 2),
                'total' => round($subtotal + $tax + (float) $order->shipping_amount, 2),
                'estimated_cost' => round($cost, 2),
            ])->save();

            $this->applyStatusSideEffects($order, $previousStatus);

            return $order;
        });
    }

    public function setStatus(PrintOrder $order, string $status): void
    {
        DB::transaction(function () use ($order, $status) {
            $previous = $order->status;
            $order->update(['status' => $status]);
            $this->applyStatusSideEffects($order, $previous);
        });
    }

    public function setBillingStatus(PrintOrder $order, string $billingStatus): void
    {
        $order->update([
            'billing_status' => $billingStatus,
            'paid_at' => $billingStatus === 'paid' ? ($order->paid_at ?? now()) : null,
        ]);
    }

    /**
     * Al entregar un pedido se descuenta una sola vez el filamento usado.
     * Si se cancela después, se devuelve.
     */
    private function applyStatusSideEffects(PrintOrder $order, ?string $previous): void
    {
        if ($order->status === 'delivered' && ! $order->delivered_at) {
            $order->forceFill(['delivered_at' => now()])->save();
        }

        $shouldBeDeducted = in_array($order->status, ['delivered'], true);

        if ($shouldBeDeducted && ! $order->stock_deducted_at) {
            $this->moveStock($order, -1);
            $order->forceFill(['stock_deducted_at' => now()])->save();
        } elseif (! $shouldBeDeducted && $order->stock_deducted_at && $order->status === 'cancelled') {
            $this->moveStock($order, 1);
            $order->forceFill(['stock_deducted_at' => null])->save();
        }
    }

    private function moveStock(PrintOrder $order, int $direction): void
    {
        foreach ($order->items()->whereNotNull('material_id')->get() as $item) {
            $grams = (int) round(((int) $item->grams_used) * (float) $item->quantity);
            if ($grams > 0) {
                Material::whereKey($item->material_id)->increment('stock_grams', $direction * $grams);
            }
        }
    }
}
