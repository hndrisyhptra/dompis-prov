<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Jobs\SyncIndihomeOrders;
use App\Models\Branch;
use App\Models\IndihomeSyncRun;
use App\Models\IndihomeWorkOrder;
use App\Models\Region;
use App\Models\ServiceArea;
use App\Models\WorkOrder;
use App\Services\IndihomeSyncService;
use App\Services\Sheets\IndihomeSheetSource;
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
        $auto = IndihomeSyncRun::create(['trigger' => 'jadwal', 'state' => 'running']);
        $url = route('indihome.orders.index');
        $this->get($url)->assertRedirect(route('login'));
        $branchUser = $this->user(Role::BranchHd);
        $branchUser->branches()->attach($this->branch);
        $this->actingAs($branchUser)->get($url)->assertOk()->assertSee('ASSIGNED-WO')
            ->assertDontSee('UNASSIGNED-WO')->assertDontSee('Data pribadi uji')
            ->assertDontSeeText('Sync Data')->assertDontSeeText('Sync History')->assertDontSee('indihome-sync-history-dialog');
        $this->post(route('indihome.orders.sync'))->assertForbidden();
        $this->getJson(route('indihome.orders.sync-status', $auto))->assertForbidden();
        $this->actingAs($this->area)->get($url)->assertOk()->assertSee('UNASSIGNED-WO')
            ->assertSeeText('Sync Data')->assertSeeText('Sync History')
            ->assertSee('aria-controls="indihome-sync-history-dialog"', false)
            ->assertSee('<dialog id="indihome-sync-history-dialog"', false)
            ->assertSee('<th scope="col">Trigger</th>', false)
            ->assertSee('<td>Manual</td>', false)->assertSee('<td>Auto</td>', false);
        $this->from($url)->post(route('indihome.orders.sync'))->assertRedirect($url);
        $queued = IndihomeSyncRun::where('state', 'queued')->sole();
        Queue::assertPushed(SyncIndihomeOrders::class, fn ($job) => $job->actorId === $this->area->getKey() && $job->runId === $queued->id);
        $statusUrl = route('indihome.orders.sync-status', $queued);
        $this->get($url)->assertOk()->assertSee('id="indihome-sync-progress"', false)
            ->assertSee('data-sync-poll="'.route('indihome.orders.sync-status', $queued, false).'"', false);
        $queued->forceFill(['created_at' => now()->subMinutes(2)])->save();
        $this->getJson($statusUrl)->assertOk()->assertJsonPath('progress', 0)->assertJsonPath('active', true)
            ->assertJsonPath('state', 'queued')->assertJsonPath('id', $queued->id)
            ->assertJsonPath('notice', 'Job sudah menunggu lebih dari satu menit. Pastikan worker Wibsy aktif dan membaca antrean yang sama.');
        $queued->update(['state' => 'running', 'stats' => ['progress' => 85, 'phase' => 'Menyimpan data ke database']]);
        $this->getJson($statusUrl)->assertOk()->assertJsonPath('progress', 85)->assertJsonPath('active', true);
        $queued->update(['state' => 'partial', 'stats' => ['read' => 4, 'new' => 1, 'updated' => 0, 'unchanged' => 2,
            'rejected' => 1, 'duplicates' => 0, 'unassigned' => 0]]);
        $this->getJson($statusUrl)->assertOk()->assertJson(['progress' => 100, 'active' => false, 'success_rate' => 75]);
        $auto->update(['state' => 'failed']);
        $this->get($url)->assertOk()->assertDontSee('id="indihome-sync-progress"', false)->assertSeeText('75,0% berhasil');
    }

    public function test_uses_master_region_and_service_area_in_work_order_list(): void
    {
        $region = Region::create(['code' => 'IDH-R1', 'name' => 'Region Master Uji']);
        $otherRegion = Region::create(['code' => 'IDH-R2', 'name' => 'Region Master Lain']);
        $this->branch->update(['region_id' => $region->getKey()]);
        $otherBranch = Branch::create(['code' => 'IDH-B2', 'name' => 'Branch Master Lain', 'region_id' => $otherRegion->getKey()]);
        $area = $this->branch->serviceAreas()->create([
            'workzone' => 'IDH-STO1', 'name' => 'Nama STO Master', 'id_regions' => $region->getKey(),
        ]);
        $otherArea = ServiceArea::create([
            'workzone' => 'IDH-STO2', 'name' => 'STO Master Lain',
            'id_regions' => $otherRegion->getKey(), 'id_branches' => $otherBranch->getKey(),
        ]);

        app(IndihomeSyncService::class)->import([IndihomeColumns::HEADERS,
            $this->sheetRow(['WONUM' => 'WO-MASTER-1', 'REGIONAL LAMA' => 'REGIONAL MENTAH', 'DATEL BARU' => 'Branch Uji', 'STO' => 'idh-sto1']),
            $this->sheetRow(['WONUM' => 'WO-MASTER-2', 'DATEL BARU' => 'Branch Master Lain', 'STO' => 'IDH-STO2']),
        ]);

        $this->actingAs($this->area)->get(route('indihome.orders.index', ['region' => $region->getKey()]))
            ->assertOk()->assertSeeText('Region Master Uji')->assertSeeText('WO-MASTER-1')
            ->assertDontSeeText('WO-MASTER-2')->assertDontSeeText('REGIONAL MENTAH')->assertDontSeeText('Regional lama / Datel baru');
        $this->get(route('indihome.orders.index', ['service_area' => $area->getKey()]))
            ->assertOk()->assertSeeText('IDH-STO1')->assertSeeText('Nama STO Master')->assertDontSeeText('WO-MASTER-2');

        $branchUser = $this->user(Role::BranchHd);
        $branchUser->branches()->attach($this->branch);
        $this->actingAs($branchUser)->get(route('indihome.orders.index'))
            ->assertOk()->assertSeeText('WO-MASTER-1')->assertDontSeeText('STO Master Lain');
        $this->get(route('indihome.orders.index', ['service_area' => $otherArea->getKey()]))->assertForbidden();
    }

    public function test_indihome_sync_rejects_invalid_sheet_configuration_before_queueing(): void
    {
        Queue::fake();
        $url = route('indihome.orders.index');
        $this->actingAs($this->area);

        config(['olo.indihome.spreadsheet_id' => 'https://example.com/spreadsheets/d/sample-spreadsheet/edit',
            'olo.indihome.sheet_name' => 'Orders']);
        $this->get($url)->assertOk()->assertSeeText('INDIHOME_SPREADSHEET_ID belum valid')->assertDontSeeText('Sync Data');
        $this->from($url)->post(route('indihome.orders.sync'))->assertRedirect($url)->assertSessionHasErrors('indihome');
        Queue::assertNothingPushed();

        config(['olo.indihome.spreadsheet_id' => '  https://docs.google.com/spreadsheets/d/sample-spreadsheet/edit?gid=1445384595#gid=1445384595  ']);
        $this->assertSame('sample-spreadsheet', IndihomeSheetSource::spreadsheetId());
        $this->get($url)->assertOk()->assertSeeText('Sync Data');
        $this->from($url)->post(route('indihome.orders.sync'))->assertRedirect($url);
        Queue::assertPushed(SyncIndihomeOrders::class);
    }

    private function sheetRow(array $values): array
    {
        return array_map(fn ($header) => $values[$header] ?? '', IndihomeColumns::HEADERS);
    }
}
