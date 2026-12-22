<?php

namespace App\Http\Controllers;

use App\Jobs\SyncIndihomeOrders;
use App\Models\IndihomeSyncRun;
use App\Models\IndihomeWorkOrder;
use App\Services\BranchOrderScope;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class IndihomeOrderController extends Controller
{
    public function index(Request $request, BranchOrderScope $scope)
    {
        $actor = $request->user();
        abort_unless($actor->role->progress(), 403);
        $filters = $request->validate(['q' => 'nullable|string|max:191', 'regional' => 'nullable|string|max:191',
            'branch' => 'nullable|integer|min:1', 'sto' => 'nullable|string|max:191', 'status' => 'nullable|string|max:191']);
        $branches = $scope->branches($actor);
        if (! empty($filters['branch'])) {
            abort_unless($branches->contains('id_branches', (int) $filters['branch']), 403);
        }
        $installed = $this->installed();
        $orders = null;
        $regions = $statuses = $runs = collect();
        if ($installed) {
            $base = IndihomeWorkOrder::visibleTo($actor);
            $regions = (clone $base)->whereNotNull('regional_lama')->whereRaw('LENGTH(regional_lama) <= 191')
                ->distinct()->orderBy('regional_lama')->pluck('regional_lama');
            $statuses = (clone $base)->whereNotNull('status')->whereRaw('LENGTH(status) <= 191')->distinct()->orderBy('status')->pluck('status');
            $orders = $base->when($filters['q'] ?? null, fn ($query, $search) => $query->where(fn ($query) => $query
                ->where('wonum', 'like', '%'.$search.'%')->orWhere('scorderno', 'like', '%'.$search.'%')->orWhere('tiket_id', 'like', '%'.$search.'%')))
                ->when($filters['regional'] ?? null, fn ($query, $value) => $query->where('regional_lama', $value))
                ->when($filters['branch'] ?? null, fn ($query, $value) => $query->where('id_branches', $value))
                ->when($filters['sto'] ?? null, fn ($query, $value) => $query->where('sto', $value))
                ->when($filters['status'] ?? null, fn ($query, $value) => $query->where('status', $value))
                ->with('assignedBranch:id_branches,name')->latest('id')->paginate(25, [
                    'id', 'id_branches', 'wonum', 'scorderno', 'crmordertype', 'regional_lama', 'datel_baru', 'sto',
                    'package_name', 'product', 'status', 'status_task', 'datecreated', 'statusdate',
                ])->withQueryString();
            if ($actor->canSync()) {
                $runs = IndihomeSyncRun::latest('id')->limit(8)->get();
            }
        }

        return view('indihome.index', ['configured' => $this->sourceConfigured()] + compact('installed', 'orders', 'branches', 'filters', 'regions', 'statuses', 'runs'));
    }

    public function sync(Request $request)
    {
        abort_unless($request->user()->canSync(), 403);
        if (! $this->installed() || ! $this->sourceConfigured()) {
            return back()->withErrors(['indihome' => 'Migrasi dan konfigurasi Google Sheets IndiHome harus tersedia sebelum sinkronisasi.']);
        }
        SyncIndihomeOrders::dispatch($request->user()->getKey());

        return back()->with('status', 'Permintaan sinkronisasi IndiHome diterima. Buka Sync History untuk melihat hasilnya.');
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
