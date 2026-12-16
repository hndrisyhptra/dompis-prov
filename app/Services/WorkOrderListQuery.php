<?php

namespace App\Services;

use App\Enums\ProgressCategory;
use App\Models\User;
use App\Support\OrderAging;
use App\Support\ProgressSummary;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

class WorkOrderListQuery
{
    public function __construct(private BranchOrderScope $scope, private OpenStuckSnapshot $snapshots) {}

    public function query(User $user, array $filters): Builder
    {
        $query = $this->scope->orders($user, $filters)
            ->when($filters['q'] ?? null, fn ($q, $value) => $q->where(fn ($q) => $q->where('no_tq_sc_id', 'like', '%'.$value.'%')->orWhere('sid', 'like', '%'.$value.'%')->orWhere('nama_olo', 'like', '%'.$value.'%')));

        return $this->applyFilters($query, $filters);
    }

    public function applyFilters(Builder $query, array $filters): Builder
    {
        $query->when($filters['status'] ?? null, fn ($q, $value) => $q->where(ProgressCategory::tryFrom($value) ? 'progress_category' : 'operational_status', $value));
        if (! empty($filters['bucket'])) {
            ProgressSummary::filter($query, $filters['bucket']);
        }
        if (! empty($filters['ps_date'])) {
            $query->psOnDate($filters['ps_date']);
        }
        if (! empty($filters['ps_from']) && ! empty($filters['ps_to'])) {
            $end = CarbonImmutable::parse($filters['ps_to'], 'Asia/Jakarta')->min(CarbonImmutable::now('Asia/Jakarta')->startOfDay());
            $query->psEligible()->where('tgl_ps', '>=', $filters['ps_from'])->where('tgl_ps', '<', $end->addDay()->toDateString());
        }
        if (! empty($filters['open_stuck_report'])) {
            if ($snapshot = $this->snapshots->load()) {
                return MappingOrderAnalyticsService::applyDetailFilters(
                    $this->snapshots->filter($query, $snapshot, $filters),
                    array_diff_key($filters, ['mapping_order' => true]),
                );
            }
            OpenStuckReport::filterProducts($query);
            $filters['mapping_order'] ??= 'open_stuck';
        }
        if (! empty($filters['aging_bucket']) && ! empty($filters['aging_on'])) {
            $column = ! empty($filters['open_stuck_report']) ? OpenStuckReport::modifiedColumn($query) : 'work_orders.tgl_order';
            OrderAging::filter($query, $filters['aging_bucket'], $filters['aging_on'], $column);
        }

        return MappingOrderAnalyticsService::applyDetailFilters($query, $filters);
    }
}
