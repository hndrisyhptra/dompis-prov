<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\MappingOrder;
use App\Models\WorkOrder;
use Carbon\Carbon;
use DOMDocument;
use DOMXPath;

class AreaOpenTransactionsTest extends OloTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->branch->update(['region_id' => 1]);
        foreach (['OPEN', 'STUCK', 'PS', 'CANCLWORK'] as $category) {
            MappingOrder::create(['status_order' => 'Transaction '.$category.'-STARTWORK', 'mapping_order' => $category]);
        }
    }

    private function order(string $id, string $mapping = 'OPEN', array $extra = []): WorkOrder
    {
        return WorkOrder::create($extra + ['source_system' => 'BIMA', 'no_tq_sc_id' => $id, 'id_branches' => $this->branch->getKey(),
            'task_bima' => 'Transaction '.$mapping, 'status_bima' => 'STARTWORK', 'progress_category' => 'SURVEY', 'jenis_pekerjaan' => 'NEW INSTALL',
            'layanan' => 'METRO', 'tgl_order' => '2026-07-01', 'source_bima_fields' => [], 'source_snapshot_hash' => hash('sha256', $id)]);
    }

    private function xpath(string $html): DOMXPath
    {
        $dom = new DOMDocument;
        @$dom->loadHTML('<?xml encoding="UTF-8">'.$html);

        return new DOMXPath($dom);
    }

    public function test_open_stuck_work_order_filter_remains_available_without_the_area_table(): void
    {
        $this->order('OPEN-UJI');
        $this->order('STUCK-UJI', 'STUCK');
        $this->order('EXCLUDED-PS', 'PS');

        foreach (['public.dashboard', 'area.dashboard'] as $dashboard) {
            if ($dashboard === 'area.dashboard') {
                $this->actingAs($this->area);
            }
            $page = $this->get(route($dashboard, ['dashboard_service' => 'wibs']))->assertOk()->assertSee('Mapping Jenis Pekerjaan')->assertSee('Mapping Aging Order')
                ->assertDontSee('OPEN &amp; STUCK per Jenis Pekerjaan', false);
            $this->assertArrayNotHasKey('transactions', $page->viewData('mappingOrders'));
        }

        $actor = $this->user(Role::BranchHd);
        $actor->branches()->attach($this->branch);
        $this->actingAs($actor)->get(route('work-orders.index', ['jenis_pekerjaan' => 'all', 'mapping_order' => 'open_stuck']))
            ->assertOk()->assertViewHas('total', 2)->assertSee('OPEN-UJI')->assertSee('STUCK-UJI')->assertDontSee('EXCLUDED-PS');
        $this->getJson(route('work-orders.index', ['mapping_order' => 'open_stuck_unsafe']))->assertUnprocessable();
    }

    public function test_ach_ps_owns_month_filter_and_daily_chart_with_unchanged_eligibility_and_empty_state(): void
    {
        $this->travelTo(Carbon::parse('2026-10-27 01:00:00', 'UTC'));
        $this->order('PS-TODAY', extra: ['progress_category' => 'CLOSE', 'task_bima' => 'Approval E2E Testing Manual', 'status_bima' => 'COMPLETE', 'tgl_ps' => '2026-10-27']);
        $this->order('PS-YESTERDAY', extra: ['progress_category' => 'CLOSE', 'task_bima' => 'Testing dan Approval', 'status_bima' => 'COMPLETE', 'tgl_ps' => '2026-10-26']);
        $this->order('MAPPING-PS-NOT-ELIGIBLE', 'PS', ['tgl_ps' => '2026-10-27']);
        $this->order('FUTURE-PS', extra: ['progress_category' => 'CLOSE', 'task_bima' => 'Approval E2E Testing Manual', 'status_bima' => 'COMPLETE', 'tgl_ps' => '2026-10-29']);
        $filters = ['tab' => 'ach-ps', 'region' => 1, 'branch' => $this->branch->getKey(), 'service' => 'METRO', 'jenis_pekerjaan' => 'NEW INSTALL', 'month' => '2026-10'];
        $this->actingAs($this->area);
        $page = $this->get(route('area.dashboard', $filters))->assertOk()->assertSee('Perolehan PS harian')->assertSee('id="month" type="month"', false)
            ->assertDontSee('Rekap jenis pekerjaan')->assertDontSee('OPEN &amp; STUCK per Jenis Pekerjaan', false)->assertDontSee('Distribusi Owner Group');
        $this->assertSame(2, $page->viewData('month_ps'));
        $this->assertNull($page->viewData('mappingOrders'));
        $series = collect($page->viewData('series'))->keyBy('date');
        $this->assertSame(1, $series['2026-10-27']['count']);
        $this->assertSame(0, $series['2026-10-29']['count']);
        foreach ($this->xpath($page->getContent())->query('//nav[@aria-label="Tab dashboard Area"]/a') as $link) {
            parse_str(parse_url($link->getAttribute('href'), PHP_URL_QUERY), $query);
            $this->assertSame('2026-10', $query['month']);
            $this->assertSame('METRO', $query['service']);
        }
        $progress = $this->get(route('area.dashboard', array_replace($filters, ['tab' => 'progress'])))->assertOk()->assertDontSee('Perolehan PS harian')->assertSee('name="month" value="2026-10"', false);
        $this->assertNull($progress->viewData('month_ps'));
        $this->get(route('area.dashboard', array_replace($filters, ['month' => '2026-09'])))->assertOk()->assertSee('Belum ada perolehan PS dalam bulan ini.');
        $this->getJson(route('area.dashboard', ['tab' => 'ach-ps-unsafe']))->assertUnprocessable();
    }
}
