<?php

namespace App\Http\Controllers\Public;

use App\Http\Resources\Public\ProjectCardResource;
use App\Http\Resources\Public\ProjectDetailResource;
use App\Models\CmsProject;
use App\Models\SlugRedirect;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class PortfolioController extends PublicController
{
    public function index(): Response
    {
        $projects = CmsProject::published()
            ->with(['cover', 'technologies', 'sections'])
            ->ordered()
            ->orderByDesc('published_at')
            ->get();

        return Inertia::render('Public/Portfolio', [
            'page' => $this->page('portfolio'),
            'projects' => ProjectCardResource::collection($projects)->resolve(),
        ]);
    }

    public function show(string $slug): Response|RedirectResponse
    {
        $project = CmsProject::published()
            ->with(['cover', 'ogImage', 'technologies', 'sections'])
            ->where('slug', $slug)
            ->first();

        if (! $project) {
            $redirect = SlugRedirect::where('model_type', 'cms_project')->where('old_slug', $slug)->first();

            abort_unless($redirect, 404);

            return redirect()->route('project.show', $redirect->new_slug, 301);
        }

        return Inertia::render('Public/Project', [
            'project' => ProjectDetailResource::make($project)->resolve(),
        ]);
    }
}
