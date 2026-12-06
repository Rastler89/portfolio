<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Media;
use App\Models\SiteSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Ajustes globales de la web: nombre, email de contacto, SEO por defecto,
 * redes sociales de la cabecera y contadores de /about-me.
 */
class SettingsController extends Controller
{
    public function edit(): Response
    {
        $s = SiteSetting::many(['site_name', 'contact_email', 'seo', 'social_links', 'counters']);
        $ogImage = isset($s['seo']['og_image_media_id']) ? Media::find($s['seo']['og_image_media_id']) : null;

        return Inertia::render('Panel/Crud/Form', [
            'labels' => ['plural' => 'Ajustes', 'singular' => 'ajustes', 'new' => 'Ajustes'],
            'title' => 'Ajustes de la web',
            'cards' => [
                ['title' => 'General', 'fields' => [
                    ['name' => 'site_name', 'label' => 'Nombre de la web', 'type' => 'text', 'required' => true],
                    ['name' => 'contact_email', 'label' => 'Email de contacto', 'type' => 'email', 'hint' => 'El que aparece al pulsar «Contacta conmigo».'],
                ]],
                ['title' => 'Redes sociales', 'fields' => [
                    ['name' => 'social_links', 'label' => 'Iconos de la cabecera', 'type' => 'repeater', 'add_label' => 'Añadir red', 'fields' => [
                        ['name' => 'network', 'label' => 'Nombre', 'type' => 'text'],
                        ['name' => 'url', 'label' => 'Enlace', 'type' => 'url'],
                        ['name' => 'icon', 'label' => 'Icono', 'type' => 'icon'],
                    ]],
                ]],
                ['title' => 'Contadores', 'fields' => [
                    ['name' => 'counters', 'label' => 'Cifras de /about-me', 'type' => 'repeater', 'add_label' => 'Añadir contador', 'fields' => [
                        ['name' => 'label', 'label' => 'Texto', 'type' => 'text'],
                        ['name' => 'value', 'label' => 'Número', 'type' => 'number'],
                    ]],
                ]],
                ['title' => 'SEO por defecto', 'side' => true, 'fields' => [
                    ['name' => 'seo.title_template', 'label' => 'Plantilla del título', 'type' => 'text', 'hint' => '%s es el título de cada página.'],
                    ['name' => 'seo.default_description', 'label' => 'Descripción por defecto', 'type' => 'textarea', 'rows' => 3, 'max' => 160],
                    ['name' => 'seo.og_image', 'label' => 'Imagen para redes sociales', 'type' => 'image'],
                ]],
            ],
            'values' => [
                'site_name' => $s['site_name'] ?? 'Rastler',
                'contact_email' => $s['contact_email'] ?? '',
                'social_links' => $s['social_links'] ?? [],
                'counters' => collect($s['counters'] ?? [])->map(fn ($c) => ['label' => $c['label'], 'value' => $c['value']])->all(),
                'seo' => [
                    'title_template' => $s['seo']['title_template'] ?? 'Rastler | %s',
                    'default_description' => $s['seo']['default_description'] ?? '',
                    'og_image' => $ogImage ? ['id' => $ogImage->id, 'url' => $ogImage->url()] : null,
                ],
            ],
            'action' => route('panel.settings.update', absolute: false),
            'method' => 'put',
            'index_url' => null,
            'delete_url' => null,
            'public_url' => '/',
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'site_name' => ['required', 'string', 'max:100'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'social_links' => ['array', 'max:12'],
            'social_links.*.network' => ['required', 'string', 'max:50'],
            'social_links.*.url' => ['required', 'url', 'max:255'],
            'social_links.*.icon' => ['nullable', 'string', 'max:50'],
            'counters' => ['array', 'max:8'],
            'counters.*.label' => ['required', 'string', 'max:60'],
            'counters.*.value' => ['required', 'integer', 'min:0'],
            'seo.title_template' => ['required', 'string', 'max:70', 'regex:/%s/'],
            'seo.default_description' => ['nullable', 'string', 'max:160'],
            'seo.og_image' => ['nullable', 'integer', 'exists:media,id'],
        ], ['seo.title_template.regex' => 'La plantilla debe incluir %s.'], [
            'site_name' => 'nombre de la web', 'contact_email' => 'email de contacto',
            'social_links.*.network' => 'nombre de la red', 'social_links.*.url' => 'enlace',
            'counters.*.label' => 'texto', 'counters.*.value' => 'número', 'seo.title_template' => 'plantilla del título',
        ]);

        $og = isset($data['seo']['og_image']) ? Media::find($data['seo']['og_image']) : null;

        $settings = [
            'site_name' => $data['site_name'],
            'contact_email' => $data['contact_email'] ?? null,
            'social_links' => array_values($data['social_links'] ?? []),
            'counters' => collect($data['counters'] ?? [])->values()
                ->map(fn ($c) => ['key' => Str::slug($c['label'], '_'), 'value' => (int) $c['value'], 'label' => $c['label']])->all(),
            'seo' => [
                'title_template' => $data['seo']['title_template'],
                'default_description' => $data['seo']['default_description'] ?? null,
                'og_image' => $og?->url(),
                'og_image_media_id' => $og?->id,
            ],
        ];

        foreach ($settings as $key => $value) {
            SiteSetting::updateOrCreate(['key' => $key], ['value' => $value]);
        }

        return back()->with('success', 'Ajustes guardados.');
    }
}
