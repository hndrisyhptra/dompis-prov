<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Jobs\SyncIndihomeOrders;
use App\Models\IndihomeSyncRun;
use App\Models\IndihomeWorkOrder;
use App\Models\WorkOrder;
use App\Services\IndihomeSyncService;
use App\Support\IndihomeColumns;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Queue;
use InvalidArgumentException;

class IndihomeMonitoringTest extends OloTestCase
{
    public function test_sync_stores_all_source_columns_and_keeps_existing_wibs_orders_separate(): void
    {
        $wibs = WorkOrder::create([
            'source_system' => 'BIMA', 'no_tq_sc_id' => '00001', 'id_branches' => $this->branch->getKey(),
            'source_bima_fields' => [], 'source_snapshot_hash' => hash('sha256', 'wibs'),
        ]);
        $before = $wibs->fresh()->getRawOriginal();
        $sync = app(IndihomeSyncService::class);
        $orders = [IndihomeColumns::HEADERS,
            $this->sheetRow(['WONUM' => '00001', 'DATEL BARU' => 'Branch Uji', 'STATUS' => 'OPEN', 'NO_HP' => '0812340000']),
            $this->sheetRow(['WONUM' => '0', 'STATUS' => 'OPEN']),
            $this->sheetRow(['WONUM' => 'DUPLICATE']),
            $this->sheetRow(['WONUM' => 'DUPLICATE']),
            $this->sheetRow(['STATUS' => 'OPEN']),
        ];
        $this->assertSame(['read' => 5, 'new' => 2, 'updated' => 0, 'unchanged' => 0, 'rejected' => 1, 'duplicates' => 2, 'unassigned' => 1], $sync->import($orders));
        $record = IndihomeWorkOrder::where('wonum', '00001')->sole();
        $this->assertEquals($this->branch->getKey(), $record->id_branches);
        $this->assertSame('0812340000', Crypt::decryptString($record->getRawOriginal('no_hp')));
        $this->assertSame(2, $sync->import($orders)['unchanged']);
        $orders = [IndihomeColumns::HEADERS, $this->sheetRow(['WONUM' => '00001', 'DATEL BARU' => 'Branch Uji', 'STATUS' => 'COMPLETE'])];
        $this->assertSame(1, $sync->import($orders)['updated']);
        $this->assertSame('COMPLETE', $record->fresh()->status);
        $this->assertDatabaseCount('indihome_work_orders', 2);
        $this->assertSame($before, $wibs->fresh()->getRawOriginal());

        $this->expectException(InvalidArgumentException::class);
        $sync->import([['WONUM', 'STATUS']]);
    }

    public function test_private_list_respects_branch_scope_and_only_area_can_request_sync(): void
    {
        config(['olo.indihome.spreadsheet_id' => 'sample-spreadsheet', 'olo.indihome.sheet_name' => 'Orders']);
        Queue::fake();
        app(IndihomeSyncService::class)->import([IndihomeColumns::HEADERS,
            $this->sheetRow(['WONUM' => 'ASSIGNED-WO', 'DATEL BARU' => 'Branch Uji', 'CUSTOMER_NAME' => 'Data pribadi uji']),
            $this->sheetRow(['WONUM' => 'UNASSIGNED-WO']),
        ]);
        IndihomeSyncRun::create(['trigger' => 'manual', 'state' => 'running', 'id_users' => $this->area->getKey()]);
        IndihomeSyncRun::create(['trigger' => 'jadwal', 'state' => 'running']);
        $url = route('indihome.orders.index');
        $this->get($url)->assertRedirect(route('login'));
        $branchUser = $this->user(Role::BranchHd);
        $branchUser->branches()->attach($this->branch);
        $this->actingAs($branchUser)->get($url)->assertOk()->assertSee('ASSIGNED-WO')
            ->assertDontSee('UNASSIGNED-WO')->assertDontSee('Data pribadi uji')
            ->assertDontSeeText('Sync Data')->assertDontSeeText('Sync History')->assertDontSee('indihome-sync-history-dialog');
        $this->post(route('indihome.orders.sync'))->assertForbidden();
        $this->actingAs($this->area)->get($url)->assertOk()->assertSee('UNASSIGNED-WO')
            ->assertSeeText('Sync Data')->assertSeeText('Sync History')
            ->assertSee('aria-controls="indihome-sync-history-dialog"', false)
            ->assertSee('<dialog id="indihome-sync-history-dialog"', false)
            ->assertSee('<th scope="col">Trigger</th>', false)
            ->assertSee('<td>Manual</td>', false)->assertSee('<td>Auto</td>', false);
        $this->from($url)->post(route('indihome.orders.sync'))->assertRedirect($url);
        Queue::assertPushed(SyncIndihomeOrders::class, fn ($job) => $job->actorId === $this->area->getKey());
    }

    private function sheetRow(array $values): array
    {
        return array_map(fn ($header) => $values[$header] ?? '', IndihomeColumns::HEADERS);
    }
}
