<?php

namespace Tests\Feature;

use App\Models\CmsExperience;
use App\Models\CmsPage;
use App\Models\CmsProject;
use App\Models\CmsService;
use App\Models\Media;
use App\Models\MenuItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PanelCmsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    public function test_every_section_of_the_panel_renders(): void
    {
        foreach (['pages', 'portfolio', 'services', 'experiences', 'testimonials', 'menu'] as $section) {
            $this->get("/panel/{$section}")->assertOk()->assertInertia(fn (Assert $p) => $p->component('Panel/Crud/Index'));
            $this->get("/panel/{$section}/create")->assertOk()->assertInertia(fn (Assert $p) => $p->component('Panel/Crud/Form'));
        }

        $this->get('/panel/settings')->assertOk()->assertInertia(fn (Assert $p) => $p->component('Panel/Crud/Form'));
        $this->get('/panel/portfolio/'.CmsProject::first()->id.'/edit')->assertOk()
            ->assertInertia(fn (Assert $p) => $p->where('values.title', 'Isister')->where('values.cover.url', '/isister.png'));
    }

    public function test_upload_an_image(): void
    {
        Storage::fake('public');

        $response = $this->postJson('/panel/media', ['file' => UploadedFile::fake()->image('portada.jpg', 800, 600)])
            ->assertCreated()
            ->assertJsonPath('width', 800);

        $media = Media::findOrFail($response->json('id'));
        Storage::disk('public')->assertExists($media->path);
        $this->assertStringStartsWith('/storage/media/', $response->json('url'));
    }

    public function test_svg_uploads_are_rejected(): void
    {
        $this->postJson('/panel/media', ['file' => UploadedFile::fake()->create('x.svg', 1, 'image/svg+xml')])
            ->assertUnprocessable();
    }

    public function test_create_a_project_with_sections_and_technologies(): void
    {
        Storage::fake('public');
        $cover = $this->postJson('/panel/media', ['file' => UploadedFile::fake()->image('c.png')])->json('id');

        $this->post('/panel/portfolio', [
            'title' => 'Nidoria',
            'slug' => '',
            'excerpt' => 'Red social de nidos',
            'description' => 'Descripción larga',
            'technologies' => ['Laravel', 'React', 'laravel'],
            'sections' => [
                ['title' => 'Objetivo', 'body' => 'Conectar'],
                ['title' => 'Resultados', 'body' => ''],
            ],
            'demo_url' => 'https://nidoria.test',
            'github_url' => '',
            'status' => 'published',
            'type' => 'web',
            'featured' => true,
            'sort_order' => 2,
            'cover' => $cover,
            'seo_title' => '',
            'seo_description' => '',
            'noindex' => false,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $project = CmsProject::where('slug', 'nidoria')->firstOrFail();
        $this->assertSame(['Laravel', 'React'], $project->technologies->pluck('name')->all());
        $this->assertCount(2, $project->sections);
        $this->assertNotNull($project->published_at);

        $this->get('/project/nidoria')->assertInertia(fn (Assert $p) => $p
            ->where('project.title', 'Nidoria')
            ->has('project.sections', 1)
            ->where('project.cover.url', fn ($url) => str_starts_with($url, '/storage/')));

        $this->get('/portfolio')->assertInertia(fn (Assert $p) => $p->has('projects', 2));
    }

    public function test_renaming_a_project_redirects_its_old_url(): void
    {
        $project = CmsProject::where('slug', 'isister')->firstOrFail();

        $this->put("/panel/portfolio/{$project->id}", [
            'title' => 'Isister', 'slug' => 'isister-app', 'status' => 'published', 'type' => 'web',
            'technologies' => [], 'sections' => [],
        ])->assertSessionHasNoErrors();

        $this->get('/project/isister')->assertRedirect('/project/isister-app');
    }

    public function test_project_validation_messages_are_in_spanish(): void
    {
        app()->setLocale('es');

        $this->post('/panel/portfolio', ['title' => '', 'status' => 'published', 'type' => 'web', 'demo_url' => 'no-es-url'])
            ->assertSessionHasErrors(['title' => 'El campo título es obligatorio.']);
    }

    public function test_services_experience_and_menu_crud(): void
    {
        $this->post('/panel/services', ['title' => 'Impresión 3D', 'description' => 'Piezas', 'icon' => 'Rocket', 'status' => 'published', 'sort_order' => 0])
            ->assertSessionHasNoErrors();
        $this->assertSame('impresion-3d', CmsService::where('title', 'Impresión 3D')->value('slug'));

        $this->post('/panel/experiences', ['role' => 'Freelance', 'company' => 'Rastler', 'started_at' => '2026-01', 'ended_at' => '', 'status' => 'published'])
            ->assertSessionHasNoErrors();
        $this->get('/about-me')->assertInertia(fn (Assert $p) => $p->where('experience.0.company', 'Rastler')->where('experience.0.is_current', true));

        $this->post('/panel/menu', ['label' => 'Blog', 'url' => '/blog', 'icon' => 'Rss', 'opens_new_tab' => false, 'is_visible' => true, 'sort_order' => 9])
            ->assertSessionHasNoErrors();
        $this->get('/')->assertInertia(fn (Assert $p) => $p->has('site.menu', 5)->where('site.menu.4.label', 'Blog'));

        $hidden = MenuItem::where('label', 'Blog')->firstOrFail();
        $this->delete("/panel/menu/{$hidden->id}");
        $this->get('/')->assertInertia(fn (Assert $p) => $p->has('site.menu', 4));

        $experience = CmsExperience::where('company', 'Rastler')->firstOrFail();
        $this->put("/panel/experiences/{$experience->id}", ['role' => 'Freelance', 'company' => 'Rastler', 'started_at' => '2026-01', 'ended_at' => '2025-01', 'status' => 'published'])
            ->assertSessionHasErrors('ended_at');
    }

    public function test_settings_update_the_whole_site(): void
    {
        $this->put('/panel/settings', [
            'site_name' => 'Rastler',
            'contact_email' => 'hola@rastler.test',
            'social_links' => [['network' => 'github', 'url' => 'https://github.com/Rastler89', 'icon' => 'Github']],
            'counters' => [['label' => 'Años de experiencia', 'value' => 8]],
            'seo' => ['title_template' => '%s · Rastler', 'default_description' => 'Web de Rastler', 'og_image' => null],
        ])->assertSessionHasNoErrors();

        $this->get('/')->assertInertia(fn (Assert $p) => $p
            ->where('site.contact_email', 'hola@rastler.test')
            ->has('site.social_links', 1)
            ->where('site.counters.0.value', 8)
            ->where('site.seo.title_template', '%s · Rastler'));
    }

    public function test_home_texts_are_editable(): void
    {
        $home = CmsPage::where('key', 'home')->firstOrFail();

        $this->get("/panel/pages/{$home->id}/edit")
            ->assertInertia(fn (Assert $p) => $p
                ->where('values.content.headline', 'Si puedes imaginarlo,')
                ->has('values.content.typed_phrases', 5)
                ->where('values.content.image.url', '/home1.png'));

        $this->put("/panel/pages/{$home->id}", [
            'title' => 'Inicio',
            'content' => [
                'headline' => 'Si lo sueñas,',
                'typed_phrases' => ['lo imprimo', '', 'lo programo'],
                'intro' => 'Hola',
                'image' => null,
                'primary_button_label' => 'Proyectos',
                'primary_button_url' => '/portfolio',
                'contact_button_label' => 'Escríbeme',
            ],
        ])->assertSessionHasNoErrors();

        $this->get('/')->assertInertia(fn (Assert $p) => $p
            ->where('page.content.headline', 'Si lo sueñas,')
            ->where('page.content.typed_phrases', ['lo imprimo', 'lo programo'])
            ->where('page.content.image', null));
    }

    public function test_cms_requires_login(): void
    {
        auth()->logout();

        $this->get('/panel/portfolio')->assertRedirect('/panel/login');
        $this->postJson('/panel/media', [])->assertUnauthorized();
    }
}
