<?php

namespace App\Cms;

use App\Models\Media;

/**
 * Campos editables de cada plantilla de página. Se usa en tres sitios:
 * el formulario del panel (fields), la validación (rules) y las props de
 * la web (resolve). Los valores se guardan en cms_pages.content.
 */
class PageTemplates
{
    /**
     * @return array<string, array<int, array<string, mixed>>>
     */
    public static function definitions(): array
    {
        return [
            'home' => [
                ['name' => 'headline', 'label' => 'Titular', 'type' => 'text', 'default' => 'Si puedes imaginarlo,'],
                ['name' => 'typed_phrases', 'label' => 'Frases que se escriben solas', 'type' => 'lines', 'hint' => 'Una por línea. Se van alternando debajo del titular.', 'default' => [
                    'puedes diseñarlo', 'puedes estructurarlo', 'puedes desarrollarlo', 'puedes implementarlo', 'puedes crearlo',
                ]],
                ['name' => 'intro', 'label' => 'Presentación', 'type' => 'textarea', 'default' => 'Como desarrollador web, puedo ayudarte a crear tu sitio web o aplicación web, con las tecnologías mas actuales y escalables. Como también crear aplicaciones multiplataforma.'],
                ['name' => 'image', 'label' => 'Foto', 'type' => 'image', 'default_static' => 'home1.png'],
                ['name' => 'primary_button_label', 'label' => 'Botón principal: texto', 'type' => 'text', 'default' => 'Ver proyectos'],
                ['name' => 'primary_button_url', 'label' => 'Botón principal: enlace', 'type' => 'text', 'default' => '/portfolio'],
                ['name' => 'contact_button_label', 'label' => 'Botón de contacto: texto', 'type' => 'text', 'hint' => 'Abre la ventana con tu email (Ajustes → Email de contacto).', 'default' => 'Contacta conmigo'],
            ],
            'about-me' => [
                ['name' => 'heading', 'label' => 'Titular', 'type' => 'text', 'default' => 'Toda mi'],
                ['name' => 'heading_highlight', 'label' => 'Titular resaltado (en azul)', 'type' => 'text', 'default' => 'trayectoria profesional'],
                ['name' => 'image', 'label' => 'Ilustración', 'type' => 'image', 'default_static' => 'avatar.png'],
            ],
            'services' => [
                ['name' => 'heading', 'label' => 'Titular', 'type' => 'text', 'default' => 'Mis'],
                ['name' => 'heading_highlight', 'label' => 'Titular resaltado (en azul)', 'type' => 'text', 'default' => 'servicios'],
                ['name' => 'intro', 'label' => 'Texto', 'type' => 'textarea', 'default' => 'Ofrezco una amplia gama de servicios para satisfacer tus necesidades.'],
                ['name' => 'image', 'label' => 'Ilustración', 'type' => 'image', 'default_static' => 'services1.png'],
            ],
            'portfolio' => [
                ['name' => 'heading', 'label' => 'Titular', 'type' => 'text', 'default' => 'Mis últimos'],
                ['name' => 'heading_highlight', 'label' => 'Titular resaltado (en azul)', 'type' => 'text', 'default' => 'trabajos realizados'],
                ['name' => 'image', 'label' => 'Ilustración', 'type' => 'image', 'default_static' => 'avatar-work.png'],
            ],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function fields(string $template): array
    {
        return array_map(
            fn (array $field) => array_diff_key($field, array_flip(['default', 'default_static'])) + ['name' => $field['name']],
            self::definitions()[$template] ?? [],
        );
    }

    /**
     * Reglas de validación para content.* de una plantilla.
     *
     * @return array<string, mixed>
     */
    public static function rules(string $template): array
    {
        $rules = [];

        foreach (self::definitions()[$template] ?? [] as $field) {
            $key = 'content.'.$field['name'];

            $rules[$key] = match ($field['type']) {
                'image' => ['nullable', 'integer', 'exists:media,id'],
                'lines' => ['nullable', 'array', 'max:20'],
                'textarea' => ['nullable', 'string', 'max:2000'],
                default => ['nullable', 'string', 'max:255'],
            };

            if ($field['type'] === 'lines') {
                $rules[$key.'.*'] = ['nullable', 'string', 'max:120'];
            }
        }

        return $rules;
    }

    /**
     * Normaliza lo enviado desde el panel (quita líneas vacías de las listas).
     *
     * @param  array<string, mixed>  $content
     * @return array<string, mixed>
     */
    public static function clean(string $template, array $content): array
    {
        foreach (self::definitions()[$template] ?? [] as $field) {
            if ($field['type'] === 'lines' && array_key_exists($field['name'], $content)) {
                $content[$field['name']] = array_values(array_filter(array_map('trim', (array) $content[$field['name']]), 'strlen'));
            }
        }

        return $content;
    }

    /**
     * Valores iniciales (los de la web original).
     *
     * @return array<string, mixed>
     */
    public static function defaults(string $template): array
    {
        $content = [];

        foreach (self::definitions()[$template] ?? [] as $field) {
            if (isset($field['default_static'])) {
                $content[$field['name']] = Media::fromStatic($field['default_static'])?->id;
            } else {
                $content[$field['name']] = $field['default'] ?? null;
            }
        }

        return $content;
    }

    /**
     * Contenido para el panel: imágenes como {id, url}.
     *
     * @param  array<string, mixed>|null  $content
     * @return array<string, mixed>
     */
    public static function forForm(string $template, ?array $content): array
    {
        return self::map($template, $content ?? [], fn (?Media $m) => $m ? ['id' => $m->id, 'url' => $m->url()] : null);
    }

    /**
     * Contenido para la web: imágenes como {url, width, height, alt}.
     *
     * @param  array<string, mixed>|null  $content
     * @return array<string, mixed>
     */
    public static function resolve(string $template, ?array $content): array
    {
        return self::map($template, $content ?? [], fn (?Media $m) => $m?->toImage());
    }

    /**
     * @param  array<string, mixed>  $content
     * @return array<string, mixed>
     */
    private static function map(string $template, array $content, callable $image): array
    {
        $definitions = self::definitions()[$template] ?? [];
        $mediaIds = collect($definitions)->where('type', 'image')->map(fn ($f) => $content[$f['name']] ?? null)->filter();
        $media = Media::whereIn('id', $mediaIds)->get()->keyBy('id');

        $result = [];
        foreach ($definitions as $field) {
            $value = $content[$field['name']] ?? null;
            $result[$field['name']] = $field['type'] === 'image' ? $image($value ? $media->get($value) : null) : $value;
        }

        return $result;
    }
}
