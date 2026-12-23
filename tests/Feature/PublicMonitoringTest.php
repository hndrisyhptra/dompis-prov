<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\WorkOrder;
use App\Services\PriorityOrderService;

class PublicMonitoringTest extends OloTestCase
{
    public function test_public_pages_use_real_data_and_expose_only_the_public_projection(): void
    {
        $this->pull([
            $this->row('PRIVATE-ORDER-REFERENCE', [6 => 'STO-UJI-PUBLIK', 8 => 'Khusus Nama Pelanggan', 9 => 'Khusus Alamat Pelanggan']),
            $this->row('BRANCH-PRIVATE-BOOKMARK'),
            $this->row('HISTORICAL-PS-BOOKMARK'),
        ]);
        [$shared, $local, $completed] = WorkOrder::orderBy('id_work_orders')->get()->all();
        $otherBranch = Branch::create(['code' => 'PUBLIC-OTHER', 'name' => 'Branch Lain Uji']);
        $local->update(['id_branches' => $otherBranch->getKey()]);
        $branchUser = $this->user();
        $branchUser->branches()->attach($otherBranch);
        $priorities = app(PriorityOrderService::class);
        $priorities->set($this->area, $shared, true);
        $priorities->set($branchUser, $local, true);
        $priorities->set($this->area, $completed, true);
        $completed->update(['progress_category' => 'CLOSE', 'task_bima' => 'Approval E2E Testing Manual', 'status_bima' => 'COMPLETE']);
        $this->assertTrue($completed->isPsEligible());
        $shared->issues()->create(['id_users' => $this->area->getKey(), 'category' => 'ACCESS',
            'description' => 'Catatan kendala internal uji', 'pic' => 'PIC internal uji']);

        $home = $this->get(route('public.dashboard', ['dashboard_service' => 'wibs']))->assertOk()->assertSeeInOrder(['Dashboard Area', 'Monitoring Prioritas', 'Work Orders'])
            ->assertSee('Login')->assertDontSee('Sync Center')->assertDontSee('List Order Prioritas')
            ->assertViewHas('summary', fn ($counts) => $counts['total'] === 3)
            ->assertSee('Progress Region &amp; Branch', false)->assertSee('Mapping Jenis Pekerjaan')
            ->assertSee('Mapping Aging Order')->assertDontSee('OPEN &amp; STUCK per Jenis Pekerjaan', false)
            ->assertSee('Penyelesaian berdasarkan bulan order')
            ->assertSee('id="dashboard-order-dialog"', false);
        $this->get(route('public.dashboard', ['tab' => 'owner-group']))->assertOk()->assertSee('Distribusi Owner Group');
        $this->get(route('public.dashboard', ['tab' => 'ach-ps', 'ps_view' => 'month']))->assertOk()
            ->assertSee('Perolehan PS harian')->assertSee('PS harian per Branch')->assertSee('Ringkas 15 hari');
        $this->assertStringContainsString('no-store', $home->headers->get('Cache-Control'));
        $this->get(route('public.priorities', ['source' => 'branch']))->assertOk()
            ->assertViewHas('report', fn ($report) => $report['total'] === 1)->assertSee('Rincian Order per Branch')
            ->assertViewHas('orders', fn ($orders) => $orders->total() === 1 && $orders->first()->id_branches === $shared->id_branches)
            ->assertSee('PRIVATE-ORDER-REFERENCE')->assertDontSee('BRANCH-PRIVATE-BOOKMARK')
            ->assertDontSee(route('work-orders.show', $shared));
        $this->get(route('public.priorities', ['tab' => 'owner-group']))->assertOk()->assertSee('Status BIMA × Owner Group');
        $this->get(route('public.priorities', ['tab' => 'issues']))->assertOk()
            ->assertSee('Order Kendala')->assertSee('Login untuk membaca catatan')->assertSee('PRIVATE-ORDER-REFERENCE')
            ->assertDontSee('Catatan kendala internal uji')->assertDontSee('PIC internal uji');
        $this->get(route('public.orders', ['branch' => $this->branch->getKey()]))->assertOk()
            ->assertSee('Cari &amp; filter order', false)->assertSee('Belum diperbarui')->assertSee('Status Bima')
            ->assertSee('>STO-UJI-PUBLIK<', false)->assertSee('STO STO-UJI-PUBLIK')
            ->assertSee('PRIVATE-ORDER-REFERENCE')->assertSee('Khusus Nama Pelanggan')->assertDontSee('Khusus Alamat Pelanggan')
            ->assertDontSee('SID-0099')->assertDontSee(route('work-orders.show', $shared));
        $this->get(route('public.orders', ['branch' => $this->branch->getKey(), 'modal' => 1]))->assertOk()
            ->assertHeader('X-Dashboard-Fragment', 'orders')->assertSee('>STO-UJI-PUBLIK<', false)
            ->assertViewHas('orders', fn ($orders) => $orders->total() === 2)
            ->assertSee('PRIVATE-ORDER-REFERENCE')->assertDontSee('SID-0099')
            ->assertSee('Khusus Nama Pelanggan')->assertDontSee('Khusus Alamat Pelanggan')
            ->assertDontSee(route('work-orders.show', $shared))
            ->assertDontSee(route('priorities.store', $shared));
    }

    public function test_private_modules_and_priority_management_still_require_login(): void
    {
        $this->pull([$this->row()]);
        $order = WorkOrder::sole();
        foreach ([
            route('area.dashboard'), route('priorities.monitoring'), route('priorities.index'),
            route('priorities.bulk.create'), route('priorities.export'), route('work-orders.index'),
            route('work-orders.export'), route('work-orders.show', $order), route('sync.index'),
            route('materials.index'), route('users.index'), route('master-data.index', 'regions'),
        ] as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }
        $this->post(route('priorities.store', $order))->assertRedirect(route('login'));
        $this->delete(route('priorities.destroy', $order))->assertRedirect(route('login'));
        $this->delete(route('priorities.reset'))->assertRedirect(route('login'));
        $this->assertDatabaseCount('work_order_priorities', 0);
    }
}
