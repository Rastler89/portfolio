<?php

namespace App\Http\Controllers\Panel;

use App\Enums\ContentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\PageRequest;
use App\Models\CmsPage;
use App\Models\SlugRedirect;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class PageController extends Controller
{
    public function index(): Response
    {
        $pages = CmsPage::query()
            ->orderByDesc('is_system')
            ->orderBy('sort_order')
            ->orderBy('title')
            ->get()
            ->map(fn (CmsPage $page) => [
                'id' => $page->id,
                'title' => $page->title,
                'path' => $page->path(),
                'template' => $page->template,
                'is_system' => $page->is_system,
                'status' => $page->status->value,
                'updated_at' => $page->updated_at?->toIso8601String(),
            ]);

        return Inertia::render('Panel/Pages/Index', ['pages' => $pages]);
    }

    public function create(): Response
    {
        return Inertia::render('Panel/Pages/Form', ['page' => null]);
    }

    public function store(PageRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $page = CmsPage::create([
            ...$data,
            'key' => 'page-'.Str::lower((string) Str::ulid()),
            'template' => CmsPage::TEMPLATE_CUSTOM,
            'is_system' => false,
            'published_at' => $data['status'] === ContentStatus::Published->value ? now() : null,
            'sort_order' => (int) CmsPage::max('sort_order') + 1,
        ]);

        return to_route('panel.pages.edit', $page)->with('success', 'Página creada.');
    }

    public function edit(CmsPage $page): Response
    {
        return Inertia::render('Panel/Pages/Form', [
            'page' => [
                'id' => $page->id,
                'title' => $page->title,
                'slug' => $page->slug,
                'path' => $page->path(),
                'template' => $page->template,
                'is_system' => $page->is_system,
                'body' => $page->body,
                'status' => $page->status->value,
                'seo_title' => $page->seo_title,
                'seo_description' => $page->seo_description,
                'noindex' => $page->noindex,
            ],
        ]);
    }

    public function update(PageRequest $request, CmsPage $page): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($page, $data) {
            $oldSlug = $page->slug;

            $page->fill($data);

            if ($page->status === ContentStatus::Published && ! $page->published_at) {
                $page->published_at = now();
            }

            $page->save();

            // Si cambia la URL de una página, la antigua redirige (301) a la nueva.
            if (! $page->is_system && $oldSlug && $oldSlug !== $page->slug) {
                SlugRedirect::where('model_type', 'cms_page')->where('old_slug', $page->slug)->delete();
                SlugRedirect::updateOrCreate(
                    ['model_type' => 'cms_page', 'old_slug' => $oldSlug],
                    ['new_slug' => $page->slug],
                );
                SlugRedirect::where('model_type', 'cms_page')->where('new_slug', $oldSlug)->update(['new_slug' => $page->slug]);
            }
        });

        return back()->with('success', 'Cambios guardados.');
    }

    public function destroy(CmsPage $page): RedirectResponse
    {
        if ($page->is_system) {
            return back()->with('error', 'Las páginas de sistema no se pueden borrar.');
        }

        $page->delete();

        return to_route('panel.pages.index')->with('success', "Página «{$page->title}» borrada.");
    }
}
