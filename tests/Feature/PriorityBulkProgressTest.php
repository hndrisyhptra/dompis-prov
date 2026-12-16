<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\ProgressStatusOption;
use App\Models\WorkOrder;
use App\Services\PriorityOrderService;

class PriorityBulkProgressTest extends OloTestCase
{
    public function test_bulk_applies_master_status_and_note_then_resolves_issues_for_selected_orders(): void
    {
        $orders = [$this->order('BULK-001'), $this->order('BULK-002')];
        $untouched = $this->order('BULK-003');
        $status = ProgressStatusOption::create(['name' => 'Menunggu akses lokasi', 'base_category' => 'HOLD']);
        $actor = $this->user();
        $actor->branches()->attach($this->branch);
        $page = route('priorities.monitoring', ['tab' => 'issues']);
        $endpoint = route('priorities.monitoring.progress');
        $this->get(route('public.priorities', ['tab' => 'issues']))->assertOk()
            ->assertDontSee('Catatan internal untuk BULK-001')->assertDontSee('data-copy-issue', false)->assertDontSee($endpoint);
        $this->patch($endpoint)->assertRedirect(route('login'));

        $this->actingAs($actor)->get($page)->assertOk()->assertSee('Update Progress Massal')
            ->assertSee('data-copy-issue-page', false)->assertSee('data-copy-issue', false)->assertSee($status->name);
        $note = "Akses belum tersedia.\nHubungi PIC sebelum kunjungan.";
        $tokens = array_map(fn ($order) => $order->getKey().':0', $orders);
        $this->from($page)->patch($endpoint, [
            'orders' => $tokens, 'progress_category' => 'status:'.$status->getKey(), 'notes' => $note,
            'resolve_issues' => 1,
        ])->assertSessionHasErrors('resolve_issues');
        $this->from($page)->patch($endpoint, [
            'orders' => $tokens, 'progress_category' => 'status:'.$status->getKey(), 'notes' => $note,
        ])->assertSessionHasNoErrors()->assertRedirect($page);
        foreach ($orders as $order) {
            $order->refresh();
            $this->assertSame(1, $order->revision);
            $this->assertSame('BLOCKED', $order->operational_status);
            $this->assertSame($status->name, $order->progressLabel());
            $this->assertSame($note, $order->events()->sole()->notes);
            $this->assertSame($note, $order->issues()->sole()->notes()->sole()->note);
        }
        $this->assertSame(0, $untouched->fresh()->revision);
        $this->get($page)->assertOk()->assertSee($status->name)->assertSee($note);

        $this->from($page)->patch($endpoint, [
            'orders' => array_map(fn ($order) => $order->getKey().':1', $orders),
            'progress_category' => 'INSTALASI', 'notes' => 'Akses dibuka dan instalasi dilanjutkan.', 'resolve_issues' => 1,
        ])->assertSessionHasNoErrors()->assertRedirect($page);
        foreach ($orders as $order) {
            $this->assertSame('INSTALASI', $order->fresh()->progress_category);
            $this->assertSame('RESOLVED', $order->issues()->sole()->status);
        }
    }

    public function test_out_of_scope_non_priority_and_stale_selections_leave_the_entire_batch_unchanged(): void
    {
        $local = $this->order('BULK-LOCAL');
        $otherBranch = Branch::create(['code' => 'BULK-OTHER', 'name' => 'Branch Lain']);
        $outside = $this->order('BULK-OUTSIDE', $otherBranch);
        $notPriority = $this->order('BULK-NOT-PRIORITY', priority: false);
        $stale = $this->order('BULK-STALE');
        $stale->update(['revision' => 1]);
        $actor = $this->user();
        $actor->branches()->attach($this->branch);
        $this->actingAs($actor);

        $endpoint = route('priorities.monitoring.progress');
        $common = ['progress_category' => 'INSTALASI', 'notes' => 'Catatan perubahan.'];
        foreach ([$outside, $notPriority] as $invalid) {
            $this->patch($endpoint, $common + ['orders' => [$local->getKey().':0', $invalid->getKey().':0']])->assertForbidden();
        }
        $this->from(route('priorities.monitoring', ['tab' => 'issues']))
            ->patch($endpoint, $common + ['orders' => [$local->getKey().':0', $stale->getKey().':0']])->assertSessionHasErrors('orders');
        $this->assertSame(0, $local->fresh()->revision);
        $this->assertSame(1, $stale->fresh()->revision);
        $this->assertDatabaseEmpty('wo_status_events');
    }

    public function test_work_order_list_can_update_assigned_orders_without_priority_bookmarks(): void
    {
        $local = $this->order('LIST-ONLY', priority: false);
        $otherBranch = Branch::create(['code' => 'LIST-OTHER', 'name' => 'Branch Lain']);
        $outside = $this->order('LIST-OUTSIDE', $otherBranch, false);
        $actor = $this->user();
        $actor->branches()->attach($this->branch);
        $this->actingAs($actor);
        $filters = ['jenis_pekerjaan' => 'all'];
        $list = route('work-orders.index', $filters);
        $bulk = route('work-orders.index', $filters + ['bulk_progress' => 1]);
        $endpoint = route('work-orders.bulk-progress');

        $this->get($list)->assertOk()->assertSee(e($bulk), false);
        $this->get($bulk)->assertOk()->assertSee($endpoint)->assertSee('Pilih WO LIST-ONLY')
            ->assertDontSee('Pilih WO LIST-OUTSIDE')->assertDontSee('data-copy-issue-page', false);
        $common = ['progress_category' => 'SURVEY', 'notes' => 'Survey dijadwalkan.'];
        $this->patch($endpoint, $common + ['orders' => [$local->getKey().':0', $outside->getKey().':0']])->assertForbidden();
        $this->assertSame(0, $local->fresh()->revision);
        $this->from($bulk)->patch($endpoint, $common + ['orders' => [$local->getKey().':0']])
            ->assertSessionHasNoErrors()->assertRedirect($bulk);
        $this->assertSame('SURVEY', $local->fresh()->progress_category);
    }

    public function test_pasted_numbers_preview_exact_matches_and_reject_stale_selection_before_applying_progress(): void
    {
        $first = $this->order('00123', priority: false);
        $second = $this->order('WO-EXACT', priority: false);
        $actor = $this->user();
        $actor->branches()->attach($this->branch);
        $this->actingAs($actor);
        $form = route('work-orders.bulk-progress.numbers');
        $previewUrl = route('work-orders.bulk-progress.preview');
        $saveUrl = route('work-orders.bulk-progress');
        $numbers = "00123\nWO-EXACT\t00123;wo-exact";

        $this->get($form)->assertOk()->assertSee('Periksa daftar');
        $preview = $this->post($previewUrl, ['numbers' => $numbers])->assertOk()
            ->assertViewHas('ready', 2)->assertSee('Duplikat input')->assertSee('Tidak ditemukan dalam cakupan');
        $this->assertDatabaseEmpty('wo_status_events');

        $second->update(['revision' => 1]);
        $progress = ['progress_category' => 'SURVEY', 'notes' => 'Jadwal survey disepakati.'];
        $this->from($form)->patch($saveUrl, $progress + ['token' => $preview->viewData('token')])
            ->assertSessionHasErrors('token');
        $this->assertSame(0, $first->fresh()->revision);

        $fresh = $this->post($previewUrl, ['numbers' => $numbers])->assertOk();
        $this->from($form)->patch(route('priorities.monitoring.progress'), $progress + ['token' => $fresh->viewData('token')])
            ->assertSessionHasErrors('token');
        $this->from($form)->patch($saveUrl, $progress + ['token' => $fresh->viewData('token')])->assertSessionHasNoErrors();
        foreach ([$first, $second] as $order) {
            $this->assertSame('SURVEY', $order->fresh()->progress_category);
            $this->assertSame($progress['notes'], $order->events()->sole()->notes);
        }
    }

    private function order(string $number, ?Branch $branch = null, bool $priority = true): WorkOrder
    {
        $order = WorkOrder::create([
            'source_system' => 'BIMA', 'no_tq_sc_id' => $number, 'id_branches' => ($branch ?? $this->branch)->getKey(),
            'source_snapshot_hash' => hash('sha256', $number), 'source_bima_fields' => [],
        ]);
        if ($priority) {
            app(PriorityOrderService::class)->set($this->area, $order, true);
        }
        $order->issues()->create([
            'id_users' => $this->area->getKey(), 'category' => 'OTHER', 'description' => 'Catatan internal untuk '.$number, 'pic' => 'PIC',
        ]);

        return $order;
    }
}
