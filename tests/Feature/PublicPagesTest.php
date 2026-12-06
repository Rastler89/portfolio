<?php

namespace Tests\Feature;

use App\Enums\ContentStatus;
use App\Models\CmsProject;
use App\Models\SlugRedirect;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

    // La migración import_data_tsx_content carga el contenido de data.tsx.

    public function test_home_renders_with_shared_site_props(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/Home')
                ->where('page.seo.title', 'Inicio')
                ->where('site.site_name', 'Rastler')
                ->has('site.social_links', 2)
                ->has('site.counters', 2)
                ->has('featured_projects', 1));
    }

    public function test_about_lists_experience_newest_first(): void
    {
        $this->get('/about-me')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/About')
                ->has('experience', 7)
                ->where('experience.0.company', 'Obliku')
                ->where('experience.0.started_at', '2025-06')
                ->where('experience.0.is_current', true));
    }

    public function test_services_lists_published_services(): void
    {
        $this->get('/services')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/Services')
                ->has('services', 5)
                ->where('services.0.icon', 'Pencil'));
    }

    public function test_portfolio_only_shows_published_projects(): void
    {
        CmsProject::create(['slug' => 'borrador', 'title' => 'Borrador', 'status' => ContentStatus::Draft]);

        $this->get('/portfolio')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/Portfolio')
                ->has('projects', 1)
                ->where('projects.0.slug', 'isister')
                ->where('projects.0.has_detail_page', true)
                ->where('projects.0.github_url', null)
                ->where('projects.0.cover.url', '/isister.png'));
    }

    public function test_project_detail_has_sections_and_seo(): void
    {
        $this->get('/project/isister')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/Project')
                ->where('project.title', 'Isister')
                ->has('project.sections', 1)
                ->where('project.sections.0.key', 'objective')
                ->where('project.seo.title', 'Isister')
                ->has('project.technologies', 2));
    }

    public function test_unpublished_or_unknown_project_returns_404(): void
    {
        CmsProject::create(['slug' => 'borrador', 'title' => 'Borrador', 'status' => ContentStatus::Draft]);

        $this->get('/project/borrador')->assertNotFound();
        $this->get('/project/no-existe')->assertNotFound();
    }

    public function test_old_slug_redirects_permanently(): void
    {
        SlugRedirect::create(['model_type' => 'cms_project', 'old_slug' => 'isister-old', 'new_slug' => 'isister']);

        $this->get('/project/isister-old')->assertRedirect('/project/isister')->assertStatus(301);
    }
}
