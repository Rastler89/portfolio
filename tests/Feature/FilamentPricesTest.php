<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Material;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class FilamentPricesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    private function filament(string $url, int $grams = 1000): Material
    {
        return Material::create(['name' => 'PLA', 'type' => 'PLA', 'cost_per_kg' => 20, 'spool_grams' => $grams, 'product_url' => $url]);
    }

    public function test_reads_shopify_variant_price(): void
    {
        Http::fake(['shop.test/products/pla-basic.js' => Http::response(['variants' => [
            ['id' => 1, 'price' => 1999, 'available' => true],
            ['id' => 2, 'price' => 2499, 'available' => true],
        ]])]);

        $this->artisan('filaments:update-prices')->assertSuccessful();
        $m = $this->filament('https://shop.test/products/pla-basic?variant=2');
        $this->artisan('filaments:update-prices');

        $this->assertSame('24.99', $m->fresh()->cost_per_kg);
        $this->assertNull($m->fresh()->price_check_error);
    }

    public function test_reads_json_ld_price_and_converts_to_kg(): void
    {
        Http::fake(['tienda.test/*' => Http::response(<<<'HTML'
            <html><head><script type="application/ld+json">
            {"@context":"https://schema.org","@graph":[{"@type":"Product","name":"PETG 750 g","offers":{"@type":"Offer","price":"15,00","priceCurrency":"EUR"}}]}
            </script></head></html>
            HTML)]);

        $m = $this->filament('https://tienda.test/petg-negro', 750);
        $this->artisan('filaments:update-prices');

        $this->assertSame('20.00', $m->fresh()->cost_per_kg); // 15 € / 0,75 kg
        $this->assertSame('15.00', $m->fresh()->last_spool_price);
    }

    public function test_reads_meta_tag_price(): void
    {
        Http::fake(['otra.test/*' => Http::response('<meta property="product:price:amount" content="18.50">')]);

        $m = $this->filament('https://otra.test/pla');
        $this->artisan('filaments:update-prices');

        $this->assertSame('18.50', $m->fresh()->cost_per_kg);
    }

    public function test_failures_keep_the_old_price_and_record_the_error(): void
    {
        Http::fake(['bloqueada.test/*' => Http::response('Forbidden', 403)]);

        $m = $this->filament('https://bloqueada.test/pla');
        $this->post('/panel/print/materials/update-prices')->assertSessionHas('error');

        $this->assertSame('20.00', $m->fresh()->cost_per_kg);
        $this->assertStringContainsString('403', $m->fresh()->price_check_error);
    }

    public function test_saving_a_filament_with_link_checks_the_price(): void
    {
        Http::fake(['shop.test/products/*' => Http::response(['variants' => [['id' => 1, 'price' => 2290, 'available' => true]]])]);

        $this->post('/panel/print/materials', [
            'name' => 'PLA Basic negro', 'type' => 'PLA', 'brand' => 'Bambu', 'color' => 'Negro', 'color_hex' => '#000000',
            'product_url' => 'https://shop.test/products/pla-basic', 'spool_grams' => 1000, 'auto_update_price' => true,
            'cost_per_kg' => 0, 'is_active' => true,
        ])->assertSessionHasNoErrors();

        $this->assertSame('22.90', Material::firstOrFail()->cost_per_kg);
        $this->get('/panel/print/materials')->assertInertia(fn (Assert $p) => $p->has('actions', 1)->where('rows.0.cost_per_kg', 22.9));
    }

    public function test_price_update_is_scheduled_daily(): void
    {
        $this->artisan('schedule:list')->expectsOutputToContain('filaments:update-prices');
    }

    public function test_clients_can_be_own_brands(): void
    {
        $this->post('/panel/clients', ['name' => 'Rastler Print', 'type' => 'brand', 'country' => 'ES'])->assertSessionHasNoErrors();
        Client::create(['name' => 'Ana']);

        $this->get('/panel/clients')->assertInertia(fn (Assert $p) => $p->where('rows.0.name', 'Rastler Print')->where('rows.0.kind', 'Submarca propia'));
        $this->get('/panel/dev/projects/create')->assertInertia(fn (Assert $p) => $p->where('cards.0.fields.1.options.1.label', 'Rastler Print (submarca)'));
    }
}
