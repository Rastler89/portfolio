<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Material;
use App\Models\Printer;
use App\Models\PrintOrder;
use App\Models\User;
use App\Services\Print\CostCalculator;
use App\Services\Print\PrintSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PrintModuleTest extends TestCase
{
    use RefreshDatabase;

    private Printer $printer;

    private Material $material;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
        $this->printer = Printer::create(['name' => 'Bambu Lab A1', 'purchase_price' => 299, 'power_watts' => 95, 'lifetime_hours' => 4320, 'spare_parts_cost' => 140]);
        $this->material = Material::create(['name' => 'PLA negro', 'type' => 'PLA', 'cost_per_kg' => 23, 'initial_grams' => 1000, 'stock_grams' => 1000]);
    }

    public function test_cost_formula_matches_the_example_calculator(): void
    {
        // 2 h, 100 g, 1 € de insumos con los parámetros por defecto del ejemplo.
        $c = CostCalculator::unit($this->printer, $this->material, 120, 100, 1, PrintSettings::get());

        $this->assertSame(2.3, $c['material']);          // 0,1 kg × 23 €
        $this->assertSame(0.07, $c['electricity']);      // 95 W × 2 h × 0,35 / 1000
        $this->assertSame(0.2, $c['wear']);              // (299 + 140) / 4320 × 2
        $this->assertSame(0.13, $c['error']);            // 5 % de lo anterior
        $this->assertSame(1.3, $c['consumables']);       // 1 € + 30 %
        $this->assertSame(4.0, $c['unit_cost']);
        $this->assertSame(11.99, $c['unit_price']);      // coste sin redondear (3,996) × 3
    }

    public function test_every_print_screen_renders(): void
    {
        $this->get('/panel/print')->assertOk()->assertInertia(fn (Assert $p) => $p->component('Panel/Print/Dashboard'));
        $this->get('/panel/print/calculator')->assertOk()->assertInertia(fn (Assert $p) => $p->component('Panel/Print/Calculator')->has('printers', 1)->has('materials', 1));
        $this->get('/panel/print/orders')->assertOk()->assertInertia(fn (Assert $p) => $p->component('Panel/Print/Orders'));
        $this->get('/panel/print/orders/create')->assertOk();

        foreach (['printers', 'materials', 'designs'] as $section) {
            $this->get("/panel/print/{$section}")->assertOk();
            $this->get("/panel/print/{$section}/create")->assertOk();
        }
    }

    public function test_order_lifecycle_totals_stock_and_billing(): void
    {
        $client = Client::create(['name' => 'Jorge']);

        $this->post('/panel/print/orders', [
            'title' => 'Lámpara Pikachu',
            'client_id' => $client->id,
            'channel' => 'direct',
            'status' => 'confirmed',
            'billing_status' => 'pending',
            'ordered_at' => now()->toDateString(),
            'shipping_amount' => 3,
            'items' => [
                ['description' => 'Pantalla', 'quantity' => 2, 'unit_price' => 10, 'printer_id' => $this->printer->id, 'material_id' => $this->material->id, 'print_minutes' => 120, 'grams_used' => 100, 'consumables_cost' => 1],
            ],
        ])->assertRedirect()->assertSessionHasNoErrors();

        $order = PrintOrder::firstOrFail();
        $this->assertStringStartsWith('PED-'.now()->year.'-0001', $order->number);
        $this->assertSame('20.00', $order->subtotal);
        $this->assertSame('23.00', $order->total);
        $this->assertSame('8.00', $order->estimated_cost);

        $this->patch("/panel/print/orders/{$order->id}/state", ['status' => 'delivered']);
        $this->assertSame(800, $this->material->fresh()->stock_grams);

        // Entregar dos veces no descuenta dos veces.
        $this->patch("/panel/print/orders/{$order->id}/state", ['status' => 'delivered']);
        $this->assertSame(800, $this->material->fresh()->stock_grams);

        $this->patch("/panel/print/orders/{$order->id}/state", ['billing_status' => 'paid']);
        $this->assertNotNull($order->fresh()->paid_at);

        $this->get('/panel/print')->assertInertia(fn (Assert $p) => $p
            ->where('totals.income', 23)
            ->where('totals.filament_kg', 0.8));

        $this->patch("/panel/print/orders/{$order->id}/state", ['status' => 'cancelled']);
        $this->assertSame(1000, $this->material->fresh()->stock_grams);
    }

    public function test_orders_need_at_least_one_piece(): void
    {
        $this->post('/panel/print/orders', ['title' => 'Vacío', 'channel' => 'direct', 'status' => 'quote', 'billing_status' => 'pending', 'ordered_at' => now()->toDateString(), 'items' => []])
            ->assertSessionHasErrors('items');
    }

    public function test_calculator_settings_are_saved(): void
    {
        $this->put('/panel/print/settings', ['electricity_kwh_price' => 0.2, 'error_rate' => 10, 'profit_multiplier' => 2.5, 'consumables_markup' => 20, 'tax_rate' => 21])
            ->assertSessionHasNoErrors();

        $this->assertSame(2.5, PrintSettings::get()['profit_multiplier']);
    }

    public function test_expense_total_is_calculated_from_base_and_vat(): void
    {
        $category = ExpenseCategory::where('slug', 'filamento')->firstOrFail();

        $this->post('/panel/expenses', [
            'description' => '1 kg de PLA', 'expense_date' => now()->toDateString(), 'area' => 'print3d',
            'expense_category_id' => $category->id, 'base_amount' => 19.01, 'tax_rate' => 21, 'payment_method' => 'card', 'is_deductible' => true,
        ])->assertSessionHasNoErrors();

        $this->assertSame('23.00', Expense::firstOrFail()->total);
        $this->get('/panel/print')->assertInertia(fn (Assert $p) => $p->where('totals.expenses', 23));
    }
}
