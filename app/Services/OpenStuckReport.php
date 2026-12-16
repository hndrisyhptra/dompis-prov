<?php

namespace App\Services;

use App\Models\Branch;
use App\Support\OrderAging;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Expression;

class OpenStuckReport
{
    public function __construct(private OpenStuckSnapshot $snapshots) {}

    // Product Name selection from the workbook's OPEN-STUCK pivot. Blank is selected too.
    private const PRODUCTS = [
        'ASTINET', 'FTTH for OLO Node', 'IP TRANSIT', 'Metro OLO', 'MetroNexia',
        'MM_GLOBAL_LINK', 'SL_WDM', 'VPN', 'VPN IP Domestik', 'VPN IP Domenstik',
    ];

    public static function includesProduct(string $product): bool
    {
        return $product === '' || in_array($product, self::PRODUCTS, true);
    }

    public static function modifiedColumn(Builder $orders): string
    {
        return "NULLIF(".$orders->getQuery()->getGrammar()->wrap('work_orders.source_bima_fields->bima_date_modified').", 'null')";
    }

    public static function filterProducts(Builder $orders): void
    {
        $product = new Expression(MappingOrderAnalyticsService::productNameExpression());
        $orders->where(fn ($query) => $query->whereIn($product, self::PRODUCTS)->orWhereNull($product));
    }

    public function summary(Builder $base, CarbonImmutable $today): array
    {
        $snapshot = $this->snapshots->load();
        if ($snapshot) {
            $counts = $this->snapshots->filter(clone $base, $snapshot)->reorder()->toBase()
                ->get(['work_orders.no_tq_sc_id', 'work_orders.id_branches'])->map(function ($order) use ($snapshot) {
                    $row = $snapshot['orders']['wo:'.$order->no_tq_sc_id];

                    return (object) ['id_branches' => $order->id_branches, 'mapping_order' => $row['category'],
                        'age_bucket' => $row['bucket'], 'report_region' => $row['region'], 'order_count' => 1];
                });
        } else {
            $base = MappingOrderAnalyticsService::applyDetailFilters(clone $base, ['mapping_order' => 'open_stuck']);
            self::filterProducts($base);
            [$aging, $bindings] = OrderAging::expression($today, self::modifiedColumn($base));
            $source = $base->reorder()->toBase()->select('work_orders.id_branches', 'work_orders.mapping_order')
                ->selectRaw($aging.' AS age_bucket', $bindings);
            $counts = $base->getConnection()->query()->fromSub($source, 'open_stuck_rows')
                ->select('id_branches', 'mapping_order', 'age_bucket')->selectRaw('COUNT(*) AS order_count')
                ->groupBy('id_branches', 'mapping_order', 'age_bucket')->get();
        }
        $branches = Branch::withTrashed()->with(['region' => fn ($query) => $query->withTrashed()])
            ->whereIn('id_branches', $counts->pluck('id_branches')->filter()->unique())->get()->keyBy('id_branches');

        $zero = array_fill_keys(array_keys(OrderAging::LABELS), 0);
        $sections = array_fill_keys(['OPEN', 'STUCK'], ['counts' => $zero, 'total' => 0, 'regions' => []]);
        $totals = $zero;
        foreach ($counts as $row) {
            $branch = $branches->get($row->id_branches);
            $regionId = $branch?->region_id;
            $regionName = $snapshot ? ($row->report_region ?? 'Tanpa Region') : ($branch?->region?->name ?? 'Tanpa Region');
            $regionKey = $snapshot ? $regionName : ($regionId ?? 'without_region');
            $branchKey = $row->id_branches ?? 'unassigned';
            $section = &$sections[$row->mapping_order];
            $section['regions'][$regionKey] ??= [
                'name' => $regionName,
                'filters' => $snapshot ? ['open_stuck_region' => $regionName]
                    : ($regionId === null ? ['without_region' => 1] : ['region' => $regionId]),
                'counts' => $zero, 'total' => 0, 'branches' => [],
            ];
            $region = &$section['regions'][$regionKey];
            $region['branches'][$branchKey] ??= [
                'name' => $branch?->name ?? 'Belum ditugaskan',
                'filters' => $row->id_branches === null ? ['unassigned' => 1] : ['branch' => $row->id_branches],
                'counts' => $zero, 'total' => 0,
            ];
            $count = (int) $row->order_count;
            $region['branches'][$branchKey]['counts'][$row->age_bucket] += $count;
            $region['branches'][$branchKey]['total'] += $count;
            $region['counts'][$row->age_bucket] += $count;
            $region['total'] += $count;
            $section['counts'][$row->age_bucket] += $count;
            $section['total'] += $count;
            $totals[$row->age_bucket] += $count;
            unset($region, $section);
        }
        foreach ($sections as &$section) {
            uasort($section['regions'], fn ($a, $b) => strnatcasecmp($a['name'], $b['name']));
            foreach ($section['regions'] as &$region) {
                uasort($region['branches'], fn ($a, $b) => strnatcasecmp($a['name'], $b['name']));
            }
            unset($region);
        }
        unset($section);

        return ['sections' => $sections, 'columns' => OrderAging::LABELS, 'totals' => $totals,
            'total' => array_sum($totals), 'date' => $snapshot['date'] ?? $today->toDateString(), 'workbook' => $snapshot !== null];
    }
}
