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

    private const PI_METRICS = [
        '1_3' => 0, '4_7' => 0, '8_14' => 0, '15_plus' => 0,
        'late' => 0, 'hi' => 0, 'h1' => 0, 'h2' => 0, 'h3_plus' => 0, 'grand' => 0,
    ];

    public const ORDER_METRICS = [
        're' => 'RE HI', 'acomp' => 'ACOMP', 'ps' => 'PS', 'est' => 'Est PS HI',
        'one_day' => 'PS One Day Service', 'ratio' => 'PS/RE HI',
    ];

    public const PROVISIONING_ORDER_METRICS = [
        '1_3' => 'PI Late 1–3 Hari', '4_7' => 'PI Late 4–7 Hari', '8_14' => 'PI Late 8–14 Hari',
        '15_plus' => 'PI Late 15+ Hari', 'late' => 'Late', 'hi' => 'HI', 'h1' => 'H+1',
        'h2' => 'H+2', 'h3_plus' => 'H+>3', 'grand' => 'Grand Total',
    ];

    private const ORDER_COLUMNS = [
        'orders.wonum', 'orders.scorderno', 'orders.sto', 'branches.name as branch',
        'orders.status', 'orders.datecreated', 'orders.statusdate',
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

        $provisioning = $this->provisioning($reportDay, $installed, array_keys($branches));

        return compact('today', 'reportDay', 'lastSourceDay', 'lastSync', 'installed', 'regions', 'area', 'provisioning');
    }

    private function provisioning(CarbonImmutable $reportDay, bool $installed, array $branchNames): array
    {
        $cutoff = $this->provisioningCutoff($reportDay);
        $branches = array_fill_keys($branchNames, self::PI_METRICS);
        if ($installed) {
            $orders = $this->piOrders($branchNames)->addSelect('orders.tgl_pi_awal', 'orders.statusdate')
                ->selectRaw('UPPER(TRIM(branches.name)) as branch');
            foreach ($orders->cursor() as $order) {
                foreach ($this->provisioningBuckets($order, $cutoff) as $bucket) {
                    $branches[$order->branch][$bucket]++;
                }
            }
        }

        $regions = [];
        foreach (array_reverse(self::TARGETS, true) as $region => $targets) {
            $regions[$region] = array_intersect_key($branches, $targets);
        }
        $total = self::PI_METRICS;
        foreach (array_keys($total) as $metric) {
            $total[$metric] = array_sum(array_column($branches, $metric));
        }

        return compact('regions', 'total', 'cutoff');
    }

    private function provisioningBuckets(object $order, CarbonImmutable $cutoff): array
    {
        $issued = $this->sourceTime($order->tgl_pi_awal);
        if ($issued === null || $issued->isAfter($cutoff)) {
            return [];
        }

        $days = (int) $issued->startOfDay()->diffInDays($cutoff->startOfDay());
        $buckets = [[0 => 'hi', 1 => 'h1', 2 => 'h2'][$days] ?? 'h3_plus', 'grand'];
        $lastMovement = max($issued, $this->sourceTime($order->statusdate) ?? $issued);
        $idleDays = intdiv($cutoff->getTimestamp() - $lastMovement->getTimestamp(), 86400);
        if ($idleDays >= 1) {
            $buckets[] = 'late';
            $buckets[] = match (true) {
                $idleDays <= 3 => '1_3',
                $idleDays <= 7 => '4_7',
                $idleDays <= 14 => '8_14',
                default => '15_plus',
            };
        }

        return $buckets;
    }

    public function orders(string $metric, string $day, ?string $region, ?string $branch, ?string $asOf = null): LengthAwarePaginator
    {
        if (! Schema::hasTable('indihome_work_orders')) {
            return new LengthAwarePaginator([], 0, 25);
        }

        $targets = $region !== null ? (self::TARGETS[$region] ?? []) : array_merge(...array_values(self::TARGETS));
        $branches = $branch === null ? array_keys($targets) : array_intersect(array_keys($targets), [$branch]);
        if (isset(self::PROVISIONING_ORDER_METRICS[$metric])) {
            $reportDay = CarbonImmutable::parse($day, 'Asia/Jakarta');
            $cutoff = $this->provisioningCutoff($reportDay);
            $asOfTime = $this->sourceTime($asOf);
            if ($asOfTime?->isSameDay($reportDay)) {
                $cutoff = min($asOfTime, $cutoff);
            }

            return $this->provisioningOrders($branches, $metric, $cutoff);
        }

        [$condition, $bindings] = $this->metricRules($day)[$metric];

        return $this->branchOrders($branches)->whereRaw($condition, $bindings)
            ->orderByDesc('orders.id')->paginate(25, self::ORDER_COLUMNS);
    }

    private function provisioningOrders(array $branches, string $metric, CarbonImmutable $cutoff): LengthAwarePaginator
    {
        $page = LengthAwarePaginator::resolveCurrentPage();
        $size = 25;
        $offset = ($page - 1) * $size;
        $matches = 0;
        $items = [];
        $orders = $this->piOrders($branches)->select([...self::ORDER_COLUMNS, 'orders.tgl_pi_awal'])->orderByDesc('orders.id');
        foreach ($orders->cursor() as $order) {
            if (! in_array($metric, $this->provisioningBuckets($order, $cutoff), true)) {
                continue;
            }
            if ($matches >= $offset && count($items) < $size) {
                $items[] = $order;
            }
            $matches++;
        }

        return new LengthAwarePaginator($items, $matches, $size, $page, ['path' => LengthAwarePaginator::resolveCurrentPath()]);
    }

    private function provisioningCutoff(CarbonImmutable $reportDay): CarbonImmutable
    {
        return min(CarbonImmutable::now('Asia/Jakarta'), $reportDay->endOfDay())->setMicrosecond(0);
    }

    private function piOrders(array $branches): Builder
    {
        return $this->branchOrders($branches)->whereRaw($this->statuses('PI'))->whereNotNull('orders.tgl_pi_awal');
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

    private function sourceTime(?string $value): ?CarbonImmutable
    {
        if (! preg_match('/\A(\d{4})-(\d{2})-(\d{2})[ T](?:[01]?\d|2[0-3]):[0-5]\d(?::[0-5]\d)?\z/', $value ?? '', $parts)
            || ! checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])) {
            return null;
        }

        return CarbonImmutable::parse($value, 'Asia/Jakarta');
    }
}
