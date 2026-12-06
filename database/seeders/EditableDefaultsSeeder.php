<?php

namespace Database\Seeders;

use App\Cms\PageTemplates;
use App\Models\CmsPage;
use App\Models\MenuItem;
use App\Models\SiteSetting;
use Illuminate\Database\Seeder;

/**
 * Textos de la web original que pasan a editarse desde el panel: contenido
 * de las páginas fijas, menú de navegación y email de contacto. Solo rellena
 * lo que está vacío, así que no pisa nada editado.
 */
class EditableDefaultsSeeder extends Seeder
{
    public function run(): void
    {
        foreach (CmsPage::where('is_system', true)->get() as $page) {
            if (empty($page->content)) {
                $page->update(['content' => PageTemplates::defaults($page->template)]);
            }
        }

        if (MenuItem::count() === 0) {
            $items = [
                ['Inicio', 'HomeIcon', '/'],
                ['Sobre mí', 'UserRound', '/about-me'],
                ['Servicios', 'BookText', '/services'],
                ['Portfolio', 'CodeSquare', '/portfolio'],
            ];

            foreach ($items as $i => [$label, $icon, $url]) {
                MenuItem::create(['label' => $label, 'icon' => $icon, 'url' => $url, 'sort_order' => $i + 1]);
            }
        }

        SiteSetting::firstOrCreate(['key' => 'contact_email'], ['value' => 'rastler89@gmail.com']);
    }
}
