<?php

namespace App\Http\Controllers\Public;

use App\Http\Resources\Public\ExperienceResource;
use App\Models\CmsExperience;
use Inertia\Inertia;
use Inertia\Response;

class AboutController extends PublicController
{
    public function __invoke(): Response
    {
        $experience = CmsExperience::published()
            ->orderByDesc('started_at')
            ->ordered()
            ->get();

        return Inertia::render('Public/About', [
            'page' => $this->page('about-me'),
            'experience' => ExperienceResource::collection($experience)->resolve(),
        ]);
    }
}
