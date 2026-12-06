<?php

namespace Database\Seeders;

use App\Enums\ContentStatus;
use App\Models\CmsExperience;
use App\Models\CmsPage;
use App\Models\CmsProject;
use App\Models\CmsService;
use App\Models\Media;
use App\Models\SiteSetting;
use App\Models\Technology;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Importa el contenido que tenía data.tsx en la web Next.js (commit 69ce5d1)
 * para que la web no pierda nada al pasar a Laravel. Es idempotente: se
 * puede ejecutar varias veces sin duplicar filas.
 */
class ImportDataTsxSeeder extends Seeder
{
    public function run(): void
    {
        $this->siteSettings();
        $this->pages();
        $this->services();
        $this->experiences();
        $this->projects();
    }

    private function siteSettings(): void
    {
        $settings = [
            'site_name' => 'Rastler',
            'seo' => [
                'title_template' => 'Rastler | %s',
                'default_description' => 'Página de inicio de Rastler',
                'og_image' => null,
            ],
            'social_links' => [
                ['network' => 'linkedin', 'url' => 'https://www.linkedin.com/in/danielmolinamunera', 'icon' => 'Linkedin'],
                ['network' => 'github', 'url' => 'https://github.com/Rastler89', 'icon' => 'Github'],
            ],
            'counters' => [
                ['key' => 'years_experience', 'value' => 7, 'label' => 'Años de experiencia'],
                ['key' => 'finished_projects', 'value' => 10, 'label' => 'Proyectos finalizados'],
            ],
        ];

        foreach ($settings as $key => $value) {
            SiteSetting::updateOrCreate(['key' => $key], ['value' => $value]);
        }
    }

    private function pages(): void
    {
        // Páginas fijas de la web: su diseño está en React; el panel edita título y SEO.
        $pages = [
            ['home', 'Inicio', '', 'Página de inicio de Rastler'],
            ['about-me', 'Acerca de mi', 'about-me', 'Trayectoria profesional de Rastler'],
            ['services', 'Servicios', 'services', 'Servicios ofrecidos por Rastler'],
            ['portfolio', 'Portfolio', 'portfolio', 'Proyectos desarrollados por Rastler'],
        ];

        foreach ($pages as $i => [$key, $title, $slug, $description]) {
            CmsPage::updateOrCreate(['key' => $key], [
                'title' => $title,
                'slug' => $slug,
                'template' => $key,
                'is_system' => true,
                'status' => ContentStatus::Published,
                'published_at' => now(),
                'sort_order' => $i + 1,
                'seo_title' => $title,
                'seo_description' => $description,
            ]);
        }
    }

    private function services(): void
    {
        $services = [
            ['Pencil', 'Diseño web', 'Diseño creativo y profesional de interfaces web intuitivas y atractivas, centradas en la experiencia del usuario'],
            ['Computer', 'Desarrollo web', 'Diseño y desarrollo de sitios web a medida, adaptados a tus necesidades'],
            ['Book', 'Documentación', 'Creación de documentación técnica para proyectos de desarrollo de software'],
            ['Rocket', 'SEO', 'Optimización de tu presencia en línea mediante estrategias de SEO avanzadas'],
            ['Workflow', 'Integraciones', 'Integración de APIs de terceros para la gestión de tu negocio'],
        ];

        foreach ($services as $i => [$icon, $title, $description]) {
            CmsService::updateOrCreate(['slug' => Str::slug($title)], [
                'title' => $title,
                'description' => $description,
                'icon' => $icon,
                'status' => ContentStatus::Published,
                'sort_order' => $i + 1,
            ]);
        }
    }

    private function experiences(): void
    {
        // data.tsx solo tenía la fecha de inicio ("Jun 2025"). Como fecha de fin
        // se toma el inicio del puesto siguiente; revísalas desde el panel.
        $experiences = [
            ['Programador PL/SQL + PHP', 'Obliku', 'Asistencia, desarrollo de herramientas PHP y Pl/SQL', '2025-06'],
            ['Programador Full Stack', 'GrupoSolutia', 'Desarrollo/mantenimiento de plataforma web en tecnologia REACT', '2024-12'],
            ['Programador PL/SQL', 'Consorci Hospitalari de Vic', 'Desarrollo/mantenimiento de scripts PL/SQL en Oracle, desarrollo/mantenimiento de interfaces gráficas con ORACLE Forms y Reports', '2023-03'],
            ['Técnico de TI', 'Optima Retail', 'Gestión de incidencias, desarrollo íntegro de un sistema de control de calidad, programación de pantallas', '2022-02'],
            ['Programador PHP', 'Easypromos', 'Desarrollo/mantenimiento de scripts PHP, desarrollo de interfaces gráficas con React', '2020-01'],
            ['Programador Web', 'Alarmas y Seguridad', 'Desarrollo de una web para la venta de alarmas y seguridad electrónica', '2019-07'],
            ['Programador', 'Bon Preu S.A.U', 'Desarrollo y mantenimiento de aplicaciones informáticas para la gestión de la empresa, mantenimiento de scripts PL/SQL, desarrollo de interfaces 4GL. Mantenimiento de base de datos Oracle y Microsoft SQL Server. Gestión de incidencias', '2017-10'],
        ];

        $previousStart = null;

        foreach ($experiences as $i => [$role, $company, $description, $start]) {
            $startedAt = Carbon::createFromFormat('Y-m-d', $start.'-01')->startOfDay();

            CmsExperience::updateOrCreate(['role' => $role, 'company' => $company], [
                'description' => $description,
                'started_at' => $startedAt,
                'ended_at' => $previousStart,
                'status' => ContentStatus::Published,
                'sort_order' => $i + 1,
            ]);

            $previousStart = $startedAt;
        }
    }

    private function projects(): void
    {
        $project = CmsProject::updateOrCreate(['slug' => 'isister'], [
            'title' => 'Isister',
            'type' => 'web',
            'description' => 'Es un portal web diseñado para centralizar y compartir información sobre la salud de las mascotas. La plataforma permite a los dueños de mascotas registrar y monitorear la salud de sus animales de compañía, incluyendo vacunaciones, visitas al veterinario, dietas, tratamientos, alergias... Una manera para compartir los datos de tu mascota en caso que necesites un cuidador o cambio de veterinario, de una forma simple y dinamica pueda alcanzar a saber todo sobre la mascota.',
            'cover_media_id' => $this->staticImage('isister.png', 'Isister')?->id,
            'github_url' => null,
            'demo_url' => 'https://isister.org',
            'status' => ContentStatus::Published,
            'featured' => true,
            'sort_order' => 1,
            'published_at' => now(),
        ]);

        $sections = [
            'objective' => ['Objetivo', 'El objetivo es crear una herramienta para compartir los datos de nuestras mascotas como también tener un lugar centralizado para todos los cuidados y recordatorios que afectan a las mascotas. Con el tiempo se buscara tener integraciones con otros sistemas de cuidados de mascotas como pueden ser los veterinarios, para ejercer un sistema de comunicación más fluido.'],
            'target_audience' => ['Público', null],
            'features' => ['Características', null],
            'results' => ['Resultados', null],
            'lessons_learned' => ['Lecciones aprendidas', null],
        ];

        $order = 0;
        foreach ($sections as $key => [$title, $body]) {
            $project->sections()->updateOrCreate(['key' => $key], [
                'title' => $title,
                'body' => $body,
                'sort_order' => ++$order,
            ]);
        }

        $technologies = collect(['Laravel', 'Next.js'])->mapWithKeys(function (string $name, int $i) {
            $technology = Technology::firstOrCreate(['slug' => Str::slug($name)], ['name' => $name]);

            return [$technology->id => ['sort_order' => $i + 1]];
        });

        $project->technologies()->sync($technologies->all());
    }

    private function staticImage(string $path, string $alt): ?Media
    {
        $file = public_path($path);

        if (! is_file($file)) {
            return null;
        }

        [$width, $height] = getimagesize($file) ?: [null, null];

        return Media::updateOrCreate(['disk' => 'static', 'path' => $path], [
            'original_name' => basename($path),
            'mime_type' => mime_content_type($file) ?: null,
            'size_bytes' => filesize($file),
            'width' => $width,
            'height' => $height,
            'alt' => $alt,
        ]);
    }
}
