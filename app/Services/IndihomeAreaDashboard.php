<?php

namespace App\Services;

use App\Models\IndihomeSyncRun;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class IndihomeAreaDashboard
{
    private const TARGETS = [
        'JATENG-DIY' => [
            'MAGELANG' => 56, 'PEKALONGAN' => 93, 'PURWOKERTO' => 65,
            'SEMARANG' => 138, 'SURAKARTA' => 100, 'YOGYAKARTA' => 112,
        ],
        'JATIM' => [
            'JEMBER' => 71, 'LAMONGAN' => 92, 'MADIUN' => 51,
            'MALANG' => 113, 'SIDOARJO' => 184, 'SURABAYA' => 290,
        ],
        'BALI NUSRA' => [
            'DENPASAR' => 165, 'FLORES' => 38, 'KUPANG' => 55, 'MATARAM' => 96,
        ],
    ];

    private const STATUS_FLAGS = [
        'STARTWORK' => 'PI', 'CONTWORK' => 'PI',
        'CANCLWORK' => 'Cancel', 'WORKFAIL' => 'Fallout',
        'INSTCOMP' => 'Acomp', 'INSTCOM' => 'Acomp', 'ACTCOMP' => 'Acomp',
        'VALCOMP' => 'Acomp', 'VALCOM' => 'Acomp', 'VALSTART' => 'Acomp',
        'COMPWORK' => 'PS',
    ];

    private const METRICS = ['target' => 0, 're' => 0, 'acomp' => 0, 'ps' => 0, 'one_day' => 0];

    public const ORDER_METRICS = [
        're' => 'RE HI', 'acomp' => 'ACOMP', 'ps' => 'PS', 'est' => 'Est PS HI',
        'one_day' => 'PS One Day Service', 'ratio' => 'PS/RE HI',
    ];

    public function report(?string $reportDate = null): array
    {
        $today = CarbonImmutable::today('Asia/Jakarta');
        $reportDay = $reportDate !== null && $reportDate <= $today->toDateString()
            ? CarbonImmutable::parse($reportDate, 'Asia/Jakarta') : $today;
        $day = $reportDay->toDateString();
        $lastSourceDay = $lastSync = null;
        $branches = [];
        foreach (self::TARGETS as $targets) {
            foreach ($targets as $branch => $target) {
                $branches[$branch] = ['target' => $target] + self::METRICS;
            }
        }

        $installed = Schema::hasTable('indihome_work_orders');
        if ($installed) {
            $lastSourceDay = $this->sourceDay(DB::table('indihome_work_orders')
                ->where('statusdate', '<', $today->addDay()->toDateString())->max('statusdate'));
            if (Schema::hasTable('indihome_sync_runs')) {
                $lastSync = IndihomeSyncRun::whereIn('state', ['success', 'partial'])->latest('finished_at')
                    ->first(['finished_at'])?->finished_at?->timezone('Asia/Jakarta');
            }
            $query = $this->branchOrders(array_keys($branches))
                ->selectRaw('UPPER(TRIM(branches.name)) as branch')
                ->groupByRaw('UPPER(TRIM(branches.name))');
            $rules = $this->metricRules($day);
            $metrics = ['re', 'acomp', 'ps', 'one_day'];
            foreach ($metrics as $metric) {
                [$condition, $bindings] = $rules[$metric];
                $query->selectRaw("SUM(CASE WHEN {$condition} THEN 1 ELSE 0 END) as {$metric}", $bindings);
            }
            foreach ($query->get() as $order) {
                foreach ($metrics as $metric) {
                    $branches[$order->branch][$metric] = (int) $order->{$metric};
                }
            }
        }

        $regions = [];
        $area = self::METRICS;
        foreach (self::TARGETS as $region => $targets) {
            $rows = array_intersect_key($branches, $targets);
            $total = self::METRICS;
            foreach (array_keys($total) as $key) {
                $total[$key] = array_sum(array_column($rows, $key));
                $area[$key] += $total[$key];
            }
            $regions[$region] = ['branches' => $rows, 'total' => $total];
        }

        return compact('today', 'reportDay', 'lastSourceDay', 'lastSync', 'installed', 'regions', 'area');
    }

    public function orders(string $metric, string $day, ?string $region, ?string $branch): LengthAwarePaginator
    {
        if (! Schema::hasTable('indihome_work_orders')) {
            return new LengthAwarePaginator([], 0, 25);
        }

        $targets = $region !== null ? (self::TARGETS[$region] ?? []) : array_merge(...array_values(self::TARGETS));
        $branches = $branch === null ? array_keys($targets) : array_intersect(array_keys($targets), [$branch]);
        [$condition, $bindings] = $this->metricRules($day)[$metric];

        return $this->branchOrders($branches)->whereRaw($condition, $bindings)
            ->orderByDesc('orders.id')->paginate(25, [
                'orders.wonum', 'orders.scorderno', 'orders.sto', 'branches.name as branch',
                'orders.status', 'orders.datecreated', 'orders.statusdate',
            ]);
    }

    private function branchOrders(array $branches): Builder
    {
        return DB::table('indihome_work_orders as orders')
            ->join('branches', 'branches.id_branches', '=', 'orders.id_branches')
            ->whereIn(DB::raw('UPPER(TRIM(branches.name))'), $branches);
    }

    private function metricRules(string $day): array
    {
        $createdDay = 'SUBSTR(orders.datecreated, 1, 10)';
        $statusDay = 'SUBSTR(orders.statusdate, 1, 10)';
        $re = $this->statuses('PI')." AND {$createdDay} BETWEEN ? AND ?";
        $acomp = $this->statuses('Acomp')." AND {$statusDay} = ?";
        $ps = $this->statuses('PS')." AND {$statusDay} = ?";
        $reDates = ['1000-01-01', $day];

        return [
            're' => [$re, $reDates],
            'acomp' => [$acomp, [$day]],
            'ps' => [$ps, [$day]],
            'est' => ["(({$acomp}) OR ({$ps}))", [$day, $day]],
            'one_day' => ["{$ps} AND {$createdDay} = ?", [$day, $day]],
            'ratio' => ["(({$ps}) OR ({$re}))", [$day, ...$reDates]],
        ];
    }

    private function statuses(string $flag): string
    {
        $statuses = implode("', '", array_keys(self::STATUS_FLAGS, $flag, true));

        return "UPPER(TRIM(orders.status)) IN ('{$statuses}')";
    }

    private function sourceDay(?string $value): ?string
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}(?=$|[ T])/', $value ?? '', $match) ? $match[0] : null;
    }
}
