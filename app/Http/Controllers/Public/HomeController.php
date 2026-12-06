<?php

namespace App\Http\Controllers\Public;

use App\Http\Resources\Public\ProjectCardResource;
use App\Models\CmsProject;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends PublicController
{
    public function __invoke(): Response
    {
        $featured = CmsProject::published()
            ->where('featured', true)
            ->with(['cover', 'technologies', 'sections'])
            ->ordered()
            ->limit(6)
            ->get();

        return Inertia::render('Public/Home', [
            'page' => $this->page('home'),
            'featured_projects' => ProjectCardResource::collection($featured)->resolve(),
        ]);
    }
}
