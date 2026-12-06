<?php

namespace App\Http\Controllers\Public;

use App\Http\Resources\Public\PageResource;
use App\Models\CmsPage;
use App\Models\SlugRedirect;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Páginas creadas desde el panel con la plantilla "custom" (/{slug}).
 */
class PageController extends PublicController
{
    public function __invoke(string $slug): Response|RedirectResponse
    {
        $page = CmsPage::published()
            ->with('ogImage')
            ->where('template', CmsPage::TEMPLATE_CUSTOM)
            ->where('slug', $slug)
            ->first();

        if (! $page) {
            $redirect = SlugRedirect::where('model_type', 'cms_page')->where('old_slug', $slug)->first();

            abort_unless($redirect, 404);

            return redirect('/'.$redirect->new_slug, 301);
        }

        return Inertia::render('Public/Page', [
            'page' => PageResource::make($page)->resolve(),
        ]);
    }
}
