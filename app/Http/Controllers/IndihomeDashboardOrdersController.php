<?php

namespace App\Http\Controllers;

use App\Services\IndihomeAreaDashboard;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class IndihomeDashboardOrdersController extends Controller
{
    public function __invoke(Request $request, IndihomeAreaDashboard $dashboard)
    {
        $filters = $request->validate([
            'metric' => ['required', Rule::in(array_keys(IndihomeAreaDashboard::ORDER_METRICS))],
            'report_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.now('Asia/Jakarta')->toDateString()],
            'region' => 'nullable|string|max:30', 'branch' => 'nullable|string|max:30',
        ]);
        $metric = $filters['metric'];
        $day = $filters['report_date'];
        $orders = $dashboard->orders($metric, $day, $filters['region'] ?? null, $filters['branch'] ?? null)->appends($filters);
        $title = IndihomeAreaDashboard::ORDER_METRICS[$metric].' · '.($filters['branch'] ?? $filters['region'] ?? 'Area 3 Jawa Bali');
        $listUrl = route($request->route()->getName(), $filters);
        $view = $request->boolean('modal') ? 'area.indihome-orders-table' : 'area.indihome-orders';

        return response()->view($view, compact('orders', 'title', 'listUrl', 'day', 'metric'))
            ->header('X-Dashboard-Fragment', 'orders')->header('Cache-Control', 'private, no-store');
    }
}
