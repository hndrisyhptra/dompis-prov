<?php

namespace App\Http\Controllers;

use App\Services\IndihomeAreaDashboard;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class IndihomeDashboardOrdersController extends Controller
{
    public function __invoke(Request $request, IndihomeAreaDashboard $dashboard)
    {
        $metrics = IndihomeAreaDashboard::ORDER_METRICS + IndihomeAreaDashboard::PROVISIONING_ORDER_METRICS;
        $filters = $request->validate([
            'metric' => ['required', Rule::in(array_keys($metrics))],
            'report_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.now('Asia/Jakarta')->toDateString()],
            'as_of' => 'nullable|date_format:Y-m-d H:i:s',
            'region' => 'nullable|string|max:30', 'branch' => 'nullable|string|max:30',
        ]);
        $metric = $filters['metric'];
        $day = $filters['report_date'];
        $provisioningList = isset(IndihomeAreaDashboard::PROVISIONING_ORDER_METRICS[$metric]);
        $orders = $dashboard->orders($metric, $day, $filters['region'] ?? null, $filters['branch'] ?? null, $filters['as_of'] ?? null)->appends($filters);
        $title = $metrics[$metric].' · '.($filters['branch'] ?? $filters['region'] ?? 'Area 3 Jawa Bali');
        $listUrl = route($request->route()->getName(), $filters);
        $view = $request->boolean('modal') ? 'area.indihome-orders-table' : 'area.indihome-orders';

        return response()->view($view, compact('orders', 'title', 'listUrl', 'day', 'metric', 'provisioningList'))
            ->header('X-Dashboard-Fragment', 'orders')->header('Cache-Control', 'private, no-store');
    }
}
