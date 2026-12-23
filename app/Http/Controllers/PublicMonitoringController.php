<?php

namespace App\Http\Controllers;

use App\Http\Requests\DashboardRequest;
use App\Http\Requests\PriorityOrderListRequest;
use App\Http\Requests\WorkOrderListRequest;
use App\Models\Branch;
use App\Models\Region;
use App\Models\WorkOrder;
use App\Services\AreaAnalyticsService;
use App\Services\BranchOrderScope;
use App\Services\IndihomeAreaDashboard;
use App\Services\OwnerGroupAnalyticsService;
use App\Services\PriorityMonitoringService;
use App\Services\PriorityOrderQuery;
use App\Services\WorkOrderListQuery;
use App\Services\WorkOrderQueueService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class PublicMonitoringController extends Controller
{
    private const ORDER_COLUMNS = [
        'no_tq_sc_id', 'id_branches', 'tgl_order', 'progress_category', 'progress_status_label', 'operational_status',
        'branch_completed_at', 'status_order', 'task_bima',
    ];

    public function dashboard(Request $request, AreaAnalyticsService $analytics, BranchOrderScope $scope, IndihomeAreaDashboard $indihome)
    {
        if ($user = $request->user()) {
            if (! $user->role->areaScope()) {
                return redirect()->route('branch.dashboard');
            }

            return redirect()->route('area.dashboard', $request->query('dashboard_service') === 'indihome'
                ? $request->only('dashboard_service', 'report_date') : []);
        }

        $filters = $request->validate(['branch' => 'nullable|integer|exists:branches,id_branches'] + DashboardRequest::filterRules(true));
        if (($filters['dashboard_service'] ?? null) === 'indihome') {
            return view('area.indihome-dashboard', $indihome->report($filters['report_date'] ?? null));
        }

        $filters += ['jenis_pekerjaan' => 'all'];
        $orders = $scope->applyFilters(WorkOrder::query(), $filters);

        return view('area.dashboard', $analytics->summarize($orders, $filters) + [
            'filters' => $filters,
            'activeTab' => $filters['tab'] ?? 'progress',
            'branches' => $this->branches(),
            'regions' => Region::withTrashed()->orderBy('name')->get(),
            'services' => $scope->services(WorkOrder::query()),
            'types' => $this->types(),
        ]);
    }

    public function priorities(Request $request, BranchOrderScope $scope, PriorityOrderQuery $priorities, PriorityMonitoringService $monitoring, OwnerGroupAnalyticsService $owners, WorkOrderQueueService $queues)
    {
        $rules = PriorityOrderListRequest::filterRules(true, true);
        // This page always represents shared Area bookmarks.
        unset($rules['source'], $rules['sort']);
        $filters = $request->validate($rules);
        $base = $scope->applyFilters(WorkOrder::query(), ['jenis_pekerjaan' => 'all'] + $filters)
            ->notPsEligible()
            ->whereHas('priorities', fn ($query) => $query->where('scope_key', 'area')->whereNull('id_branches'));
        $this->searchStatus($base, $filters);
        $priorities->filterBima($base, $filters);
        $priorities->filterProgress($base, $filters);
        $queues->apply($base, $filters['state'] ?? 'all', $this->today());
        $activeTab = $filters['tab'] ?? 'branch';
        $regionProgress = $activeTab === 'progress-region' ? $monitoring->progressByRegion($base) : null;
        $query = (clone $base)->with('assignedBranch:id_branches,name');
        if ($activeTab === 'issues') {
            $monitoring->updatedOrders($query)->without('issues');
        }

        return view('priorities.monitoring', [
            'report' => $regionProgress ?? $monitoring->summary($base),
            'regionProgress' => $regionProgress,
            'branchOwners' => $activeTab === 'owner-group' ? $owners->summary($base) : null,
            'orders' => $regionProgress === null ? $query->orderBy('id_branches')->orderBy('task_bima')->orderBy('id_work_orders')
                ->paginate(25, self::ORDER_COLUMNS)->appends($filters) : null,
            'filters' => $filters, 'activeTab' => $activeTab, 'branches' => $this->branches(), 'area' => true,
        ]);
    }

    public function orders(Request $request, BranchOrderScope $scope, WorkOrderListQuery $list, WorkOrderQueueService $queues)
    {
        $filters = $request->validate(['sto' => 'prohibited', 'sto_missing' => 'prohibited'] + WorkOrderListRequest::filterRules());
        $base = $scope->applyFilters(WorkOrder::query(), $filters);
        $list->applyFilters($base, $filters);
        $this->searchStatus($base, $filters);
        $today = $this->today();
        $query = $queues->apply(clone $base, $filters['queue'] ?? 'all', $today)->with('assignedBranch:id_branches,name');
        $modal = $request->boolean('modal');
        if (! $modal) {
            $query->orderByRaw('CASE WHEN last_progress_at IS NULL THEN 0 ELSE 1 END');
        }
        $orders = $query->latest('tgl_order')->latest('id_work_orders')->paginate(25, [...self::ORDER_COLUMNS, 'nama_olo', 'sto'])->appends($filters);
        if ($modal) {
            return response()->view('dashboard.orders', [
                'orders' => $orders,
                'listUrl' => route('public.orders', array_diff_key($filters, ['modal' => true])),
            ])->header('X-Dashboard-Fragment', 'orders');
        }

        return view('work-orders.index', [
            'orders' => $orders, 'queueCounts' => $queues->counts($base, $today),
            'branches' => $this->branches(), 'types' => $this->types(), 'filters' => $filters, 'total' => $orders->total(),
            'contextRegion' => isset($filters['region']) ? Region::withTrashed()->find($filters['region'])?->name : null,
        ]);
    }

    private function branches()
    {
        return Branch::withTrashed()->orderBy('name')->get();
    }

    private function types()
    {
        return WorkOrder::distinct()->orderBy('jenis_pekerjaan')->pluck('jenis_pekerjaan')
            ->map(fn ($type) => strtoupper(trim($type ?? '', ' ')) ?: 'TANPA JENIS')->unique();
    }

    private function today(): CarbonImmutable
    {
        return CarbonImmutable::now('Asia/Jakarta')->startOfDay();
    }

    private function searchStatus(Builder $query, array $filters): void
    {
        if (! empty($filters['q'])) {
            $query->where('status_order', 'like', '%'.$filters['q'].'%');
        }
    }
}
