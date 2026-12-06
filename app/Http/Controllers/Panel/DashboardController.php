<?php

namespace App\Http\Controllers\Panel;

use App\Enums\ContentStatus;
use App\Http\Controllers\Controller;
use App\Models\CmsPage;
use App\Models\CmsProject;
use App\Models\CmsService;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('Panel/Dashboard', [
            'stats' => [
                'pages' => CmsPage::count(),
                'projects' => CmsProject::where('status', ContentStatus::Published)->count(),
                'services' => CmsService::where('status', ContentStatus::Published)->count(),
            ],
        ]);
    }
}
