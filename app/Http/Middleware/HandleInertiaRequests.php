<?php

namespace App\Http\Middleware;

use App\Models\ClientUser;
use App\Models\MenuItem;
use App\Models\SiteSetting;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'site' => fn () => $this->site($request),
            'auth' => [
                'user' => fn () => $request->user()?->only('id', 'name', 'email'),
            ],
            // Persona del cliente que ha entrado en el portal (/clientes).
            'portal' => fn () => ($u = $request->user('client')) instanceof ClientUser ? [
                'name' => $u->name,
                'email' => $u->email,
                'client' => $u->client?->name,
            ] : null,
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
        ];
    }

    /**
     * Ajustes globales de la web pública (nombre, SEO por defecto, redes y
     * contadores). Están en todas las páginas a través del layout.
     *
     * @return array<string, mixed>
     */
    private function site(Request $request): array
    {
        $settings = SiteSetting::many(['site_name', 'seo', 'social_links', 'counters', 'contact_email']);

        return [
            'site_name' => $settings['site_name'] ?? config('app.name'),
            'base_url' => $request->getSchemeAndHttpHost(),
            'seo' => [
                'title_template' => 'Rastler | %s',
                'default_description' => null,
                'og_image' => null,
                ...($settings['seo'] ?? []),
            ],
            'social_links' => $settings['social_links'] ?? [],
            'counters' => $settings['counters'] ?? [],
            'contact_email' => $settings['contact_email'] ?? null,
            'menu' => MenuItem::where('is_visible', true)->orderBy('sort_order')->get(['label', 'icon', 'url', 'opens_new_tab']),
        ];
    }
}
