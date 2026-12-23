<?php

namespace App\Http\Controllers;

use App\Jobs\SyncIndihomeOrders;
use App\Models\IndihomeSyncRun;
use App\Models\IndihomeWorkOrder;
use App\Models\Region;
use App\Models\ServiceArea;
use App\Services\BranchOrderScope;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class IndihomeOrderController extends Controller
{
    public function index(Request $request, BranchOrderScope $scope)
    {
        $actor = $request->user();
        abort_unless($actor->role->progress(), 403);
        $filters = $request->validate(['q' => 'nullable|string|max:191', 'region' => 'nullable|integer|min:1',
            'branch' => 'nullable|integer|min:1', 'service_area' => 'nullable|integer|min:1',
            'sto' => 'nullable|string|max:191', 'status' => 'nullable|string|max:191']);
        $branches = $scope->branches($actor);
        if (! empty($filters['branch'])) {
            abort_unless($branches->contains('id_branches', (int) $filters['branch']), 403);
        }
        $installed = $this->installed();
        $orders = null;
        $regions = $serviceAreas = $stos = $statuses = $runs = collect();
        if ($installed) {
            $base = IndihomeWorkOrder::visibleTo($actor);
            $regions = Region::whereIn('id_regions', $branches->pluck('region_id')->filter())
                ->orderBy('name')->get(['id_regions', 'name']);
            $serviceAreas = ServiceArea::whereIn('id_branches', $branches->modelKeys())
                ->orderBy('workzone')->get(['id_service_areas', 'workzone', 'name']);
            $stos = $serviceAreas->keyBy(fn ($area) => mb_strtoupper(trim($area->workzone)));
            $serviceArea = isset($filters['service_area']) ? $serviceAreas->find((int) $filters['service_area']) : null;
            abort_if(isset($filters['region']) && ! $regions->find((int) $filters['region']), 403);
            abort_if(isset($filters['service_area']) && ! $serviceArea, 403);
            $statuses = (clone $base)->whereNotNull('status')->whereRaw('LENGTH(status) <= 191')->distinct()->orderBy('status')->pluck('status');
            $orders = $base->when($filters['q'] ?? null, fn ($query, $search) => $query->where(fn ($query) => $query
                ->where('wonum', 'like', '%'.$search.'%')->orWhere('scorderno', 'like', '%'.$search.'%')->orWhere('tiket_id', 'like', '%'.$search.'%')))
                ->when($filters['region'] ?? null, fn ($query, $value) => $query
                    ->whereHas('assignedBranch', fn ($branch) => $branch->where('region_id', $value)))
                ->when($filters['branch'] ?? null, fn ($query, $value) => $query->where('id_branches', $value))
                ->when($serviceArea?->workzone ?? $filters['sto'] ?? null, fn ($query, $value) => $query
                    ->whereRaw('UPPER(TRIM(sto)) = ?', [mb_strtoupper(trim($value))]))
                ->when($filters['status'] ?? null, fn ($query, $value) => $query->where('status', $value))
                ->with('assignedBranch:id_branches,name')->latest('id')->paginate(25, [
                    'id', 'id_branches', 'wonum', 'scorderno', 'crmordertype', 'sto',
                    'package_name', 'product', 'status', 'status_task', 'datecreated', 'statusdate',
                ])->withQueryString();
            if ($actor->canSync()) {
                $runs = IndihomeSyncRun::latest('id')->limit(8)->get();
            }
        }

        $currentRun = $runs->firstWhere('id', session('indihome_sync_run')) ?? $runs->first();

        return view('indihome.index', ['configured' => $this->sourceConfigured()] + compact(
            'installed', 'orders', 'branches', 'filters', 'regions', 'serviceAreas', 'stos', 'statuses', 'runs', 'currentRun',
        ));
    }

    public function sync(Request $request)
    {
        abort_unless($request->user()->canSync(), 403);
        if (! $this->installed() || ! $this->sourceConfigured()) {
            return back()->withErrors(['indihome' => 'Migrasi dan konfigurasi Google Sheets IndiHome harus tersedia sebelum sinkronisasi.']);
        }
        $run = SyncIndihomeOrders::enqueue($request->user()->getKey());
        if ($run === null) {
            return back()->withErrors(['indihome' => 'Sinkronisasi sudah menunggu atau gagal masuk antrean. Periksa worker dan Sync History.']);
        }

        return back()->with('indihome_sync_run', $run->id);
    }

    public function syncStatus(IndihomeSyncRun $run)
    {
        return response()->json($run->progressStatus())->header('Cache-Control', 'private, no-store');
    }

    private function installed(): bool
    {
        return Schema::hasTable('indihome_work_orders') && Schema::hasTable('indihome_sync_runs');
    }

    private function sourceConfigured(): bool
    {
        return filled(config('olo.indihome.spreadsheet_id')) && filled(config('olo.indihome.sheet_name'));
    }
}
