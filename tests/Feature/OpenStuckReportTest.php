<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\WorkOrder;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Crypt;

class OpenStuckReportTest extends OloTestCase
{
    public function test_product_selection_and_modified_age_match_the_area_and_work_order_modal(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-16 09:00:00', 'Asia/Jakarta'));
        $this->branch->update(['region_id' => 1]);
        $this->order('AGE-7', 'OPEN', 'ASTINET', '2026-12-09');
        $this->order('AGE-14', 'OPEN', 'Metro OLO', '2026-12-02');
        $this->order('AGE-28', 'STUCK', null, '2026-11-18');
        $this->order('AGE-29', 'STUCK', 'VPN', '2026-11-17');
        $this->order('MISSING-CREATED', 'STUCK', 'VPN IP Domenstik', null);
        $this->order('EXCLUDED-PRODUCT', 'OPEN', 'CNDC', '2026-12-16');
        $this->order('EXCLUDED-DARK-FIBER', 'OPEN', 'Dark Fiber', '2026-12-16');
        $this->order('EXCLUDED-INFRASHARING', 'OPEN', 'Infrasharing Tiang Package and VAS', '2026-12-16');
        $this->order('EXCLUDED-STATUS', 'PS', 'ASTINET', '2026-12-16');

        $public = $this->get(route('public.dashboard', ['tab' => 'open-stuck']))->assertOk()
            ->assertSee('OPEN &amp; STUCK per Umur Order', false)->assertSee('Umur dari Date Modified');
        $report = $public->viewData('openStuckReport');
        $this->assertSame(5, $report['total']);
        $this->assertSame(['0_7' => 1, '7_14' => 1, '14_28' => 1, 'over_28' => 1, 'unknown' => 1], $report['totals']);
        $this->assertSame(2, $report['sections']['OPEN']['regions'][1]['total']);
        $this->assertSame(3, $report['sections']['STUCK']['regions'][1]['total']);

        $filters = ['open_stuck_report' => 1, 'mapping_order' => 'STUCK', 'region' => 1, 'jenis_pekerjaan' => 'all',
            'aging_on' => '2026-12-16', 'aging_bucket' => 'over_28', 'modal' => 1];
        $this->get(route('public.orders', $filters))->assertOk()->assertSee('AGE-29')->assertDontSee('AGE-28')
            ->assertDontSee('MISSING-CREATED')->assertViewHas('orders', fn ($orders) => $orders->total() === 1);
        $this->actingAs($this->area)->get(route('area.dashboard', ['tab' => 'open-stuck']))->assertOk()
            ->assertViewHas('openStuckReport', $report);
        $this->get(route('work-orders.index', array_replace($filters, ['aging_bucket' => 'unknown'])))->assertOk()
            ->assertViewHas('orders', fn ($orders) => $orders->pluck('no_tq_sc_id')->all() === ['MISSING-CREATED']);
    }

    public function test_region_expands_into_branch_totals_with_matching_order_links(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-16 09:00:00', 'Asia/Jakarta'));
        $this->branch->update(['region_id' => 1]);
        $otherBranch = Branch::create(['code' => 'Z-TEST', 'name' => 'Branch Z', 'region_id' => 1]);
        $this->order('BRANCH-A', 'OPEN', 'VPN', '2026-12-16');
        $this->order('BRANCH-Z', 'OPEN', 'VPN', '2026-12-16', $otherBranch);
        $this->order('WITHOUT-BRANCH', 'OPEN', 'VPN', '2026-12-16');
        WorkOrder::where('no_tq_sc_id', 'WITHOUT-BRANCH')->update(['id_branches' => null]);

        $response = $this->get(route('public.dashboard', ['tab' => 'open-stuck']))->assertOk()
            ->assertSee('data-region-expand', false)
            ->assertSee('aria-controls="open-stuck-open-region-0"', false)
            ->assertSee('id="open-stuck-open-region-0" data-region-body hidden', false)
            ->assertSee('Branch Z')->assertSee('Belum ditugaskan');

        $report = $response->viewData('openStuckReport');
        $regions = $report['sections']['OPEN']['regions'];
        $this->assertSame(3, $report['total']);
        $this->assertSame(2, $regions[1]['counts']['0_7']);
        $this->assertSame([$this->branch->getKey(), $otherBranch->getKey()], array_keys($regions[1]['branches']));
        $this->assertSame(1, $regions[1]['branches'][$otherBranch->getKey()]['counts']['0_7']);
        $this->assertSame(1, $regions['without_region']['branches']['unassigned']['total']);

        $base = ['jenis_pekerjaan' => 'all', 'open_stuck_report' => 1, 'mapping_order' => 'OPEN'];
        $branchFilters = $base + ['region' => 1, 'branch' => $otherBranch->getKey(), 'aging_bucket' => '0_7', 'aging_on' => '2026-12-16'];
        $branchUrl = route('public.orders', $branchFilters);
        $response->assertSee('href="'.e($branchUrl).'"', false);
        $this->get($branchUrl.'&modal=1')->assertOk()
            ->assertViewHas('orders', fn ($orders) => $orders->pluck('no_tq_sc_id')->all() === ['BRANCH-Z']);

        $unassignedUrl = route('public.orders', $base + ['without_region' => 1, 'unassigned' => 1]);
        $response->assertSee('href="'.e($unassignedUrl).'"', false);
        $this->get($unassignedUrl.'&modal=1')->assertOk()
            ->assertViewHas('orders', fn ($orders) => $orders->pluck('no_tq_sc_id')->all() === ['WITHOUT-BRANCH']);

        $this->actingAs($this->area)->get(route('area.dashboard', ['tab' => 'open-stuck']))->assertOk()
            ->assertViewHas('openStuckReport', $report)
            ->assertSee('href="'.e(route('work-orders.index', $branchFilters)).'"', false);
        $this->get(route('work-orders.index', $branchFilters + ['modal' => 1]))->assertOk()
            ->assertViewHas('orders', fn ($orders) => $orders->pluck('no_tq_sc_id')->all() === ['BRANCH-Z']);
    }

    public function test_snapshot_category_and_age_match_dashboard_and_drilldown(): void
    {
        $this->order('IN-WORKBOOK', 'PS', 'VPN', '2026-12-16');
        $this->order('WORKBOOK-CANCELLED', 'STUCK', 'VPN', '2026-12-16');
        $file = tempnam(sys_get_temp_dir(), 'open-stuck-test-');
        config(['olo.open_stuck_snapshot_path' => $file]);
        file_put_contents($file, Crypt::encryptString(json_encode([
            'date' => '2026-12-16',
            'orders' => ['wo:IN-WORKBOOK' => [
                'id' => 'IN-WORKBOOK', 'category' => 'STUCK', 'bucket' => 'over_28', 'region' => 'JATIM',
            ]],
        ], JSON_THROW_ON_ERROR)));
        try {
            $report = $this->get(route('public.dashboard', ['tab' => 'open-stuck']))->assertOk()->viewData('openStuckReport');
            $this->assertSame(1, $report['sections']['STUCK']['regions']['JATIM']['counts']['over_28']);
            $this->get(route('public.orders', [
                'open_stuck_report' => 1, 'open_stuck_region' => 'JATIM', 'mapping_order' => 'STUCK',
                'aging_bucket' => 'over_28', 'aging_on' => '2026-12-16', 'jenis_pekerjaan' => 'all', 'modal' => 1,
            ]))->assertOk()->assertViewHas('orders', fn ($orders) => $orders->pluck('no_tq_sc_id')->all() === ['IN-WORKBOOK']);
        } finally {
            unlink($file);
        }
    }

    private function order(string $id, string $status, ?string $product, ?string $created, ?Branch $branch = null): void
    {
        $order = WorkOrder::create([
            'source_system' => 'BIMA', 'no_tq_sc_id' => $id, 'id_branches' => ($branch ?? $this->branch)->getKey(),
            'jenis_pekerjaan' => 'MODIFY', 'layanan' => $product, 'tgl_order' => $created,
            'source_snapshot_hash' => hash('sha256', $id), 'source_bima_fields' => ['bima_date_modified' => $created],
        ]);
        WorkOrder::whereKey($order->getKey())->update(['mapping_order' => $status]);
    }
}
