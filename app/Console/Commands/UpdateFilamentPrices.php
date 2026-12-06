<?php

namespace App\Console\Commands;

use App\Models\Material;
use App\Services\Print\FilamentPriceFetcher;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('filaments:update-prices')]
#[Description('Actualiza el precio por kg de los filamentos que tienen enlace a su tienda')]
class UpdateFilamentPrices extends Command
{
    public function handle(FilamentPriceFetcher $fetcher): int
    {
        $materials = Material::where('auto_update_price', true)->whereNotNull('product_url')->get();

        foreach ($materials as $material) {
            $before = (float) $material->cost_per_kg;
            $fetcher->update($material);

            $material->price_check_error
                ? $this->components->warn("{$material->name}: {$material->price_check_error}")
                : $this->components->info(sprintf('%s: %.2f → %.2f €/kg', $material->name, $before, $material->cost_per_kg));

            if (! app()->runningUnitTests()) {
                sleep(1); // sin prisa: no saturar las tiendas
            }
        }

        return self::SUCCESS;
    }
}
