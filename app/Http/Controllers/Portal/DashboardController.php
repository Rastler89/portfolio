<?php

namespace App\Http\Controllers\Portal;

use App\Models\ClientRequest;
use App\Models\DevProject;
use App\Models\DevTask;
use App\Models\PrintOrder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends PortalController
{
    public function __invoke(Request $request): Response
    {
        $clientId = $this->clientId($request);

        $orders = PrintOrder::where('client_id', $clientId)->whereNotIn('status', ['delivered', 'cancelled'])->latest('ordered_at')->get();
        $requests = ClientRequest::where('client_id', $clientId)->whereNotIn('status', ['done', 'rejected'])->latest()->get();
        $projectIds = DevProject::where('client_id', $clientId)->pluck('id');

        return Inertia::render('Portal/Dashboard', [
            'stats' => [
                'orders_open' => $orders->count(),
                'quotes_waiting' => $orders->filter->awaitsClientAnswer()->count(),
                'requests_open' => $requests->count(),
                'tasks_in_progress' => DevTask::whereIn('dev_project_id', $projectIds)->where('is_client_visible', true)->whereIn('status', ['in_progress', 'review'])->count(),
            ],
            'orders' => $orders->take(5)->map(fn (PrintOrder $o) => OrderController::summary($o))->values(),
            'requests' => $requests->take(5)->map(fn (ClientRequest $r) => RequestController::summary($r))->values(),
        ]);
    }
}
