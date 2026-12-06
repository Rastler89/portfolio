<?php

namespace App\Http\Controllers\Public;

use App\Http\Resources\Public\ServiceResource;
use App\Models\CmsService;
use Inertia\Inertia;
use Inertia\Response;

class ServicesController extends PublicController
{
    public function __invoke(): Response
    {
        return Inertia::render('Public/Services', [
            'page' => $this->page('services'),
            'services' => ServiceResource::collection(CmsService::published()->ordered()->get())->resolve(),
        ]);
    }
}
