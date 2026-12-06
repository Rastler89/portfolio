<?php

namespace App\Services\Print;

use App\Models\Material;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Lee el precio de una bobina en la página de su tienda y actualiza el €/kg.
 *
 * Funciona sin configurar nada en la mayoría de tiendas, porque casi todas
 * publican el precio en formato estándar para Google:
 *   1. Tiendas Shopify (Bambu Lab, Elegoo, Sunlu…): /products/x.js
 *   2. Datos estructurados schema.org (JSON-LD «Product» → «offers»)
 *   3. Metaetiquetas product:price:amount / og:price:amount
 *
 * Amazon y tiendas que bloquean bots no suelen funcionar: en ese caso el
 * error queda guardado y el precio se mantiene.
 */
class FilamentPriceFetcher
{
    public function update(Material $material): Material
    {
        try {
            $price = $this->fetch((string) $material->product_url);

            $material->forceFill([
                'last_spool_price' => $price,
                'cost_per_kg' => round($price * 1000 / max(1, $material->spool_grams), 2),
                'price_checked_at' => now(),
                'price_check_error' => null,
            ])->save();
        } catch (RuntimeException $e) {
            $material->forceFill(['price_checked_at' => now(), 'price_check_error' => Str::limit($e->getMessage(), 250)])->save();
        }

        return $material;
    }

    /**
     * Precio (en euros) de la página de producto.
     */
    public function fetch(string $url): float
    {
        if (! filter_var($url, FILTER_VALIDATE_URL) || ! Str::startsWith($url, ['https://', 'http://'])) {
            throw new RuntimeException('La URL del producto no es válida.');
        }

        if (str_contains(parse_url($url, PHP_URL_PATH) ?? '', '/products/')) {
            $price = $this->fromShopify($url);
            if ($price !== null) {
                return $price;
            }
        }

        $response = $this->client()->get($url);

        if (! $response->successful()) {
            throw new RuntimeException("La tienda respondió con un error {$response->status()}.");
        }

        $html = $response->body();
        $price = $this->fromJsonLd($html) ?? $this->fromMetaTags($html);

        if ($price === null || $price <= 0) {
            throw new RuntimeException('No se encontró el precio en la página.');
        }

        return $price;
    }

    private function client()
    {
        return Http::timeout(15)
            ->connectTimeout(5)
            ->withHeaders([
                'User-Agent' => 'Mozilla/5.0 (compatible; RastlerPriceBot/1.0)',
                'Accept-Language' => 'es-ES,es;q=0.9',
            ]);
    }

    /**
     * Shopify publica el producto en JSON añadiendo .js a la URL. Si la URL
     * lleva ?variant=…, se usa el precio de esa variante (color/peso).
     */
    private function fromShopify(string $url): ?float
    {
        $parts = parse_url($url);
        parse_str($parts['query'] ?? '', $query);
        $endpoint = "{$parts['scheme']}://{$parts['host']}".rtrim($parts['path'], '/').'.js';

        $response = $this->client()->acceptJson()->get($endpoint);

        if (! $response->successful() || ! is_array($response->json('variants'))) {
            return null;
        }

        $variants = collect($response->json('variants'));
        $variant = isset($query['variant'])
            ? $variants->firstWhere('id', (int) $query['variant'])
            : ($variants->firstWhere('available', true) ?? $variants->first());

        // Shopify da los precios en céntimos.
        return isset($variant['price']) ? round($variant['price'] / 100, 2) : null;
    }

    private function fromJsonLd(string $html): ?float
    {
        preg_match_all('#<script[^>]+type=["\']application/ld\+json["\'][^>]*>(.*?)</script>#is', $html, $matches);

        foreach ($matches[1] as $json) {
            $data = json_decode(html_entity_decode(trim($json)), true);
            if (! is_array($data)) {
                continue;
            }

            $price = $this->findOfferPrice($data);
            if ($price !== null) {
                return $price;
            }
        }

        return null;
    }

    /**
     * Busca recursivamente un Product → offers → price / lowPrice.
     *
     * @param  array<mixed>  $node
     */
    private function findOfferPrice(array $node): ?float
    {
        $type = (array) ($node['@type'] ?? []);

        if (in_array('Product', $type, true) && isset($node['offers'])) {
            $offers = isset($node['offers']['@type']) || isset($node['offers']['price']) ? [$node['offers']] : (array) $node['offers'];

            foreach ($offers as $offer) {
                $value = $offer['price'] ?? $offer['lowPrice'] ?? ($offer['priceSpecification']['price'] ?? null);
                if ($value !== null && is_numeric($normalized = $this->normalize((string) $value))) {
                    return (float) $normalized;
                }
            }
        }

        foreach ($node as $value) {
            if (is_array($value) && ($price = $this->findOfferPrice($value)) !== null) {
                return $price;
            }
        }

        return null;
    }

    private function fromMetaTags(string $html): ?float
    {
        if (preg_match('#<meta[^>]+(?:property|name)=["\'](?:product:price:amount|og:price:amount)["\'][^>]+content=["\']([^"\']+)["\']#i', $html, $m)
            || preg_match('#<meta[^>]+content=["\']([^"\']+)["\'][^>]+(?:property|name)=["\'](?:product:price:amount|og:price:amount)["\']#i', $html, $m)) {
            $value = $this->normalize($m[1]);

            return is_numeric($value) ? (float) $value : null;
        }

        return null;
    }

    /** "19,99" o "1.019,99" -> "19.99" / "1019.99" */
    private function normalize(string $value): string
    {
        $value = preg_replace('/[^\d.,]/', '', $value) ?? '';

        if (str_contains($value, ',')) {
            $value = str_replace(['.', ','], ['', '.'], $value);
        }

        return $value;
    }
}
