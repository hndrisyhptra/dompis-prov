<?php

namespace App\Services;

use App\Models\Branch;
use App\Support\OrderAging;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class MappingOrderAnalyticsService
{
    public const CATEGORIES = ['PS', 'CANCLWORK', 'OPEN', 'STUCK'];

    public static function applyDetailFilters(Builder $query, array $filters): Builder
    {
        if (! empty($filters['mapping_order'])) {
            $filters['mapping_order'] === 'open_stuck'
                ? $query->whereRaw(self::categoryExpression($query).' IN (?, ?)', ['OPEN', 'STUCK'])
                : $query->whereRaw(self::categoryExpression($query).' = ?', [$filters['mapping_order']]);
        }
        if (! empty($filters['sto_missing'])) {
            $query->whereRaw(self::stoExpression($query).' = ?', ['']);
        } elseif (isset($filters['sto']) && $filters['sto'] !== '') {
            $query->whereRaw(self::stoExpression($query).' = ?', [$filters['sto']]);
        }

        return $query;
    }

    public static function productNameExpression(): string
    {
        return "NULLIF(TRIM(work_orders.layanan), '')";
    }

    public function openByProduct(Builder $base): array
    {
        $filters = ['mapping_order' => 'OPEN'];
        $rows = self::applyDetailFilters(clone $base, $filters)->reorder()->setEagerLoads([])
            ->select('work_orders.id_branches')->selectRaw(self::productNameExpression().' AS product_name');
        $byBranch = $base->getConnection()->query()->fromSub($rows->toBase(), 'open_orders')
            ->select('id_branches', 'product_name')->selectRaw('COUNT(*) AS order_count')
            ->groupBy('id_branches', 'product_name');
        // Use one label per database collation group across all branches, just like the service filter.
        $counts = $base->getConnection()->query()->fromSub($byBranch, 'branch_products')
            ->select('id_branches', 'order_count')
            ->selectRaw('MIN(product_name) OVER (PARTITION BY product_name) AS product_label')->get();
        $branches = Branch::withTrashed()->with(['region' => fn ($query) => $query->withTrashed()])
            ->whereIn('id_branches', $counts->pluck('id_branches')->filter()->unique())->get()->keyBy('id_branches');

        $regions = [];
        $columns = [];
        $totals = [];
        $total = 0;
        foreach ($counts as $row) {
            $branch = $branches->get($row->id_branches);
            $regionId = $branch?->region_id;
            $regionKey = $regionId ?? 'without_region';
            $branchKey = $row->id_branches ?? 'unassigned';
            $regions[$regionKey] ??= ['name' => $branch?->region?->name ?? 'Tanpa Region',
                'filters' => $regionId === null ? ['without_region' => 1] : ['region' => $regionId],
                'counts' => [], 'total' => 0, 'branches' => []];
            $regions[$regionKey]['branches'][$branchKey] ??= ['name' => $branch?->name ?? 'Belum ditugaskan',
                'filters' => $row->id_branches === null ? ['unassigned' => 1] : ['branch' => $row->id_branches],
                'counts' => [], 'total' => 0];
            $count = (int) $row->order_count;
            $productKey = $row->product_label === null ? 'missing' : 'service:'.$row->product_label;
            $columns[$productKey] ??= [
                'name' => $row->product_label ?? 'Layanan belum terisi',
                'filters' => $row->product_label === null ? ['service_missing' => 1] : ['service' => $row->product_label],
            ];
            $regions[$regionKey]['branches'][$branchKey]['counts'][$productKey] = $count;
            $regions[$regionKey]['branches'][$branchKey]['total'] += $count;
            $regions[$regionKey]['counts'][$productKey] = ($regions[$regionKey]['counts'][$productKey] ?? 0) + $count;
            $regions[$regionKey]['total'] += $count;
            $totals[$productKey] = ($totals[$productKey] ?? 0) + $count;
            $total += $count;
        }
        uasort($columns, fn ($left, $right) => isset($left['filters']['service_missing']) <=> isset($right['filters']['service_missing'])
            ?: strnatcasecmp($left['name'], $right['name']) ?: strcmp($left['name'], $right['name']));
        uasort($regions, fn ($left, $right) => strnatcasecmp($left['name'], $right['name']));
        foreach ($regions as &$region) {
            uasort($region['branches'], fn ($left, $right) => strnatcasecmp($left['name'], $right['name']));
        }
        unset($region);

        return compact('filters', 'columns', 'regions', 'totals', 'total');
    }

    public function summary(Builder $base, bool $area, string $jobType = 'all', ?Collection $branches = null): array
    {
        $category = self::categoryExpression($base);
        // Classify within the scoped row query, then group plain derived columns.
        // MariaDB ONLY_FULL_GROUP_BY rejects some nested NULLIF/TRIM expressions otherwise.
        $rows = (clone $base)->reorder()->setEagerLoads([])->select('work_orders.id_branches')
            ->selectRaw($category.' AS mapping_category');
        if (! $area) {
            $sto = self::stoExpression($base);
            $rows->selectRaw($sto.' AS sto_key');
        } else {
            $rows->selectRaw("COALESCE(NULLIF(UPPER(TRIM(work_orders.jenis_pekerjaan)), ''), 'TANPA JENIS') AS job_type");
            $agingDate = CarbonImmutable::now('Asia/Jakarta')->startOfDay();
            [$agingExpression, $agingBindings] = OrderAging::expression($agingDate);
            $rows->selectRaw($agingExpression.' AS aging_bucket', $agingBindings);
        }
        $query = $base->getConnection()->query()->fromSub($rows->toBase(), 'mapping_rows')
            ->select('id_branches', 'mapping_category')->selectRaw('COUNT(*) AS order_count')->groupBy('id_branches', 'mapping_category');
        if (! $area) {
            $query->addSelect('sto_key')->groupBy('sto_key');
        } else {
            $query->addSelect('job_type', 'aging_bucket')->groupBy('job_type', 'aging_bucket');
        }
        $aggregates = $query->get();
        $branches ??= Branch::withTrashed()->with(['region' => fn ($q) => $q->withTrashed()])
            ->whereIn('id_branches', $aggregates->pluck('id_branches')->filter()->unique())->get()->keyBy('id_branches');
        $zero = array_fill_keys([...self::CATEGORIES, 'unmapped'], 0);
        $rows = [];
        $totals = $zero;
        $jobTypes = ['counts' => [], 'total' => 0, 'regions' => []];
        $agingZero = array_fill_keys(array_keys(OrderAging::LABELS), 0);
        $aging = ['counts' => $agingZero, 'total' => 0, 'regions' => []];
        foreach ($aggregates as $aggregate) {
            $branch = $branches->get($aggregate->id_branches);
            $id = $area ? $branch?->region_id : $aggregate->id_branches;
            $key = $id ?? 'unassigned';
            $name = $area ? ($branch?->region?->name ?? 'Tanpa Region') : ($branch?->name ?? 'Belum ditugaskan');
            $selection = $area ? ['region' => $id, 'without_region' => $id === null ? 1 : null]
                : ['branch' => $id, 'unassigned' => $id === null ? 1 : null];
            $rows[$key] ??= ['name' => $name, 'filters' => $selection, 'counts' => $zero, 'total' => 0, 'children' => []];
            $group = $aggregate->mapping_category;
            $count = (int) $aggregate->order_count;
            $rows[$key]['counts'][$group] += $count;
            $rows[$key]['total'] += $count;
            $totals[$group] += $count;
            if ($area) {
                $this->addJobTypeCount($jobTypes, $aggregate->job_type, $count, $key, $name, $selection, $aggregate->id_branches, $branch);
            }
            if ($area && $group === 'OPEN') {
                $bucket = $aggregate->aging_bucket;
                $aging['counts'][$bucket] += $count;
                $aging['total'] += $count;
                $aging['regions'][$key] ??= ['name' => $name, 'filters' => $selection, 'counts' => $agingZero, 'total' => 0, 'branches' => []];
                $aging['regions'][$key]['counts'][$bucket] += $count;
                $aging['regions'][$key]['total'] += $count;
                $branchKey = $aggregate->id_branches ?? 'unassigned';
                $aging['regions'][$key]['branches'][$branchKey] ??= ['name' => $branch?->name ?? 'Belum ditugaskan',
                    'filters' => ['branch' => $aggregate->id_branches, 'unassigned' => $aggregate->id_branches === null ? 1 : null], 'counts' => $agingZero, 'total' => 0];
                $aging['regions'][$key]['branches'][$branchKey]['counts'][$bucket] += $count;
                $aging['regions'][$key]['branches'][$branchKey]['total'] += $count;
            }
            if (! $area) {
                $stoKey = 'sto:'.$aggregate->sto_key;
                $rows[$key]['children'][$stoKey] ??= ['name' => $aggregate->sto_key === '' ? 'STO belum terisi' : $aggregate->sto_key,
                    'filters' => $selection + ['sto' => $aggregate->sto_key === '' ? null : $aggregate->sto_key, 'sto_missing' => $aggregate->sto_key === '' ? 1 : null],
                    'counts' => $zero, 'total' => 0];
                $rows[$key]['children'][$stoKey]['counts'][$group] += $count;
                $rows[$key]['children'][$stoKey]['total'] += $count;
            }
        }
        uasort($rows, fn ($a, $b) => strnatcasecmp($a['name'], $b['name']));
        foreach ($rows as &$row) {
            uasort($row['children'], fn ($a, $b) => strnatcasecmp($a['name'], $b['name']) ?: strcmp($a['name'], $b['name']));
        }
        unset($row);
        uasort($aging['regions'], fn ($a, $b) => strnatcasecmp($a['name'], $b['name']));
        foreach ($aging['regions'] as &$region) {
            uasort($region['branches'], fn ($a, $b) => strnatcasecmp($a['name'], $b['name']));
        }
        unset($region);
        $aging['columns'] = array_diff_key(OrderAging::LABELS, $aging['counts']['unknown'] ? [] : ['unknown' => true]);
        $aging['date'] = $area ? $agingDate->toDateString() : null;

        return ['area' => $area, 'rows' => $rows, 'totals' => $totals, 'total' => array_sum($totals),
            'jobTypes' => $area ? $this->jobTypeMatrix($jobTypes, $jobType) : null,
            'aging' => $area ? $aging : null,
            'columns' => [...self::CATEGORIES, ...($totals['unmapped'] ? ['unmapped'] : [])]];
    }

    private function addJobTypeCount(array &$report, string $type, int $count, int|string $regionKey, string $regionName, array $regionFilters, ?int $branchId, ?Branch $branch): void
    {
        $report['regions'][$regionKey] ??= ['name' => $regionName, 'filters' => $regionFilters, 'counts' => [], 'total' => 0, 'branches' => []];
        $region = &$report['regions'][$regionKey];
        $branchKey = $branchId ?? 'unassigned';
        $region['branches'][$branchKey] ??= ['name' => $branch?->name ?? 'Belum ditugaskan',
            'filters' => ['branch' => $branchId, 'unassigned' => $branchId === null ? 1 : null], 'counts' => [], 'total' => 0];

        $report['counts'][$type] = ($report['counts'][$type] ?? 0) + $count;
        $report['total'] += $count;
        $region['counts'][$type] = ($region['counts'][$type] ?? 0) + $count;
        $region['total'] += $count;
        $region['branches'][$branchKey]['counts'][$type] = ($region['branches'][$branchKey]['counts'][$type] ?? 0) + $count;
        $region['branches'][$branchKey]['total'] += $count;
    }

    private function jobTypeMatrix(array $report, string $jobType): array
    {
        $default = $jobType === 'all' ? ['NEW INSTALL', 'MODIFY', 'DISCONNECT'] : [strtoupper(trim($jobType, ' '))];
        $extra = array_diff(array_keys($report['counts']), $default);
        natcasesort($extra);
        $labels = ['NEW INSTALL' => 'New Install', 'MODIFY' => 'Modify', 'DISCONNECT' => 'Disconnect',
            'SUSPEND' => 'Suspend', 'RESUME' => 'Resume', 'TANPA JENIS' => 'Tanpa jenis'];
        $columns = [];
        foreach (array_merge($default, $extra) as $type) {
            $columns[$type] = ['name' => $labels[$type] ?? $type, 'filters' => ['jenis_pekerjaan' => $type]];
        }
        uasort($report['regions'], fn ($a, $b) => strnatcasecmp($a['name'], $b['name']));
        foreach ($report['regions'] as &$region) {
            uasort($region['branches'], fn ($a, $b) => strnatcasecmp($a['name'], $b['name']));
        }
        unset($region);

        return ['columns' => $columns, 'regions' => $report['regions'],
            'totals' => array_replace(array_fill_keys(array_keys($columns), 0), $report['counts']), 'total' => $report['total']];
    }

    private static function categoryExpression(Builder $query): string
    {
        $binary = $query->getConnection()->getDriverName() === 'mysql' ? 'BINARY ' : '';

        return 'CASE WHEN '.$binary."work_orders.mapping_order IN ('PS', 'CANCLWORK', 'OPEN', 'STUCK') THEN ".$binary."work_orders.mapping_order ELSE 'unmapped' END";
    }

    private static function stoExpression(Builder $query): string
    {
        $binary = $query->getConnection()->getDriverName() === 'mysql' ? 'BINARY ' : '';

        return $binary."COALESCE(NULLIF(TRIM(work_orders.sto), ''), '')";
    }
}
