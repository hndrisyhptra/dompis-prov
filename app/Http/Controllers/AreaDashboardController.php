<?php

namespace App\Http\Controllers;

use App\Http\Requests\DashboardRequest;
use App\Models\Region;
use App\Models\WorkOrder;
use App\Services\AreaAnalyticsService;
use App\Services\BranchOrderScope;
use App\Services\IndihomeAreaDashboard;
use Illuminate\Support\Facades\Gate;

class AreaDashboardController extends Controller
{
    public function index(DashboardRequest $request, AreaAnalyticsService $analytics, BranchOrderScope $scope, IndihomeAreaDashboard $indihome)
    {
        Gate::authorize('area-dashboard');
        $filters = $request->validated();

        if (DashboardRequest::areaService($filters) === 'indihome') {
            return view('area.indihome-dashboard', $indihome->report($filters['report_date'] ?? null));
        }

        return view('area.dashboard', $analytics->summary($request->user(), $filters) + [
            'filters' => $filters, 'activeTab' => $filters['tab'] ?? 'progress', 'regions' => Region::withTrashed()->orderBy('name')->get(), 'branches' => $scope->branches($request->user()),
            'services' => $scope->services(WorkOrder::visibleTo($request->user())),
            'types' => WorkOrder::visibleTo($request->user())->distinct()->orderBy('jenis_pekerjaan')->pluck('jenis_pekerjaan')->map(fn ($type) => strtoupper(trim($type ?? '', ' ')) ?: 'TANPA JENIS')->unique(),
        ]);
    }
}
