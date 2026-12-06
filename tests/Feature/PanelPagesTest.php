<?php

namespace Tests\Feature;

use App\Models\CmsPage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PanelPagesTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
    }

    public function test_index_lists_the_four_system_pages(): void
    {
        $this->actingAs($this->user)->get('/panel/pages')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Panel/Crud/Index')
                ->has('rows', 4)
                ->where('rows.0.title', 'Inicio')
                ->where('rows.0.path', '/')
                ->where('rows.0.locked', true));
    }

    public function test_pages_require_login(): void
    {
        $this->get('/panel/pages')->assertRedirect('/panel/login');
        $this->post('/panel/pages', ['title' => 'x'])->assertRedirect('/panel/login');
    }

    public function test_create_publish_and_view_a_custom_page(): void
    {
        $this->actingAs($this->user)->post('/panel/pages', [
            'title' => 'Sobre el taller',
            'slug' => '',
            'body' => '<h2>Impresión 3D</h2><p>Hago <strong>piezas</strong> a medida.</p><script>alert(1)</script><p onclick="x()">ok</p>',
            'status' => 'published',
            'seo_title' => '',
            'seo_description' => '',
            'noindex' => false,
        ])->assertRedirect();

        $page = CmsPage::where('slug', 'sobre-el-taller')->firstOrFail();
        $this->assertFalse($page->is_system);
        $this->assertNotNull($page->published_at);

        $this->get('/sobre-el-taller')
            ->assertOk()
            ->assertInertia(fn (Assert $p) => $p
                ->component('Public/Page')
                ->where('page.title', 'Sobre el taller')
                ->where('page.seo.title', 'Sobre el taller')
                ->where('page.body_html', fn (string $html) => str_contains($html, '<h2>Impresión 3D</h2>')
                    && str_contains($html, '<strong>piezas</strong>')
                    && ! str_contains($html, '<script>')
                    && ! str_contains($html, 'onclick')));
    }

    public function test_draft_pages_are_not_public(): void
    {
        $this->actingAs($this->user)->post('/panel/pages', [
            'title' => 'Borrador', 'status' => 'draft', 'noindex' => false,
        ]);

        $this->get('/borrador')->assertNotFound();
    }

    public function test_reserved_and_duplicate_slugs_are_rejected(): void
    {
        $this->actingAs($this->user);

        $this->post('/panel/pages', ['title' => 'Portfolio', 'slug' => 'portfolio', 'status' => 'draft'])
            ->assertSessionHasErrors('slug');

        $this->post('/panel/pages', ['title' => 'Uno', 'slug' => 'contacto', 'status' => 'draft']);
        $this->post('/panel/pages', ['title' => 'Dos', 'slug' => 'contacto', 'status' => 'draft'])
            ->assertSessionHasErrors('slug');
    }

    public function test_changing_the_slug_redirects_the_old_url(): void
    {
        $this->actingAs($this->user)->post('/panel/pages', ['title' => 'Contacto', 'status' => 'published']);
        $page = CmsPage::where('slug', 'contacto')->firstOrFail();

        $this->put("/panel/pages/{$page->id}", ['title' => 'Contacto', 'slug' => 'contactar', 'status' => 'published'])
            ->assertSessionHasNoErrors();

        $this->get('/contacto')->assertRedirect('/contactar')->assertStatus(301);
        $this->get('/contactar')->assertOk();
    }

    public function test_system_pages_only_change_title_and_seo(): void
    {
        $about = CmsPage::where('key', 'about-me')->firstOrFail();

        $this->actingAs($this->user)->put("/panel/pages/{$about->id}", [
            'title' => 'Sobre mí',
            'slug' => 'hackeado',
            'status' => 'draft',
            'seo_title' => 'Mi trayectoria',
            'seo_description' => 'Quién soy',
            'content' => ['heading' => 'Mi', 'heading_highlight' => 'camino'],
        ])->assertSessionHasNoErrors();

        $about->refresh();
        $this->assertSame('Sobre mí', $about->title);
        $this->assertSame('about-me', $about->slug);
        $this->assertSame('published', $about->status->value);

        $this->get('/about-me')->assertInertia(fn (Assert $p) => $p
            ->where('page.seo.title', 'Mi trayectoria')
            ->where('page.content.heading', 'Mi')
            ->where('page.content.heading_highlight', 'camino')
            ->where('page.content.image.url', '/avatar.png'));
    }

    public function test_system_pages_cannot_be_deleted_but_custom_ones_can(): void
    {
        $home = CmsPage::where('key', 'home')->firstOrFail();
        $this->actingAs($this->user)->delete("/panel/pages/{$home->id}");
        $this->assertNotSoftDeleted($home);

        $this->post('/panel/pages', ['title' => 'Temporal', 'status' => 'published']);
        $page = CmsPage::where('slug', 'temporal')->firstOrFail();

        $this->delete("/panel/pages/{$page->id}")->assertRedirect('/panel/pages');
        $this->assertSoftDeleted($page);
        $this->get('/temporal')->assertNotFound();
    }

    public function test_health_route_is_not_taken_by_pages(): void
    {
        $this->get('/up')->assertOk();
    }
}
