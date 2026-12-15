<?php

namespace Tests\Feature;

use App\Models\MappingOwnergrup;
use App\Models\OwnerGroup;
use App\Models\WorkOrder;
use App\Services\MasterDataService;
use App\Services\PriorityOrderService;

class OwnerGroupMasterTest extends OloTestCase
{
    public function test_area_can_manage_groups_and_changes_flow_through_existing_mapping_and_reports(): void
    {
        $url = '/master-data/owner-groups';
        $this->get($url)->assertRedirect('/login');
        $this->actingAs($this->user())->get($url)->assertForbidden();
        $this->actingAs($this->area)->get($url)->assertOk()->assertSee('Manage Owner Grup')->assertSee('DISTRICT');
        $this->get($url.'/create')->assertOk()->assertSee('Nama kelompok');
        $this->post($url, ['name' => '  New Owner Team  '])->assertSessionHasNoErrors();
        $group = OwnerGroup::where('name', 'NEW OWNER TEAM')->sole();
        $version = app(MasterDataService::class)->version($group);
        $this->post($url, ['name' => 'new owner team'])->assertSessionHasErrors('name');
        $this->post($url, ['name' => 'unmapped'])->assertSessionHasErrors('name');
        $this->get('/master-data/mapping-owner-groups/create')->assertOk()->assertSee('value="NEW OWNER TEAM"', false);

        $this->pull([$this->row('GROUP-ORDER')]);
        $order = WorkOrder::where('no_tq_sc_id', 'GROUP-ORDER')->sole();
        WorkOrder::whereKey($order->getKey())->update(['owner_grup' => 'OWNER RAW TEAM', 'mapping_order' => 'OPEN']);
        $before = $order->fresh()->getRawOriginal();
        $this->post('/master-data/mapping-owner-groups', [
            'owner_grup' => 'OWNER RAW TEAM', 'kelompok_ownergrup' => $group->name, 'active' => 1,
        ])->assertSessionHasNoErrors();
        $mapping = MappingOwnergrup::where('owner_grup', 'OWNER RAW TEAM')->sole();
        app(PriorityOrderService::class)->set($this->area, $order->fresh(), true);
        $this->get($url.'/'.$group->getKey().'/delete')->assertOk()->assertSee('Data masih digunakan');
        $this->delete($url.'/'.$group->getKey(), ['version' => $version, 'confirmed' => 1])->assertSessionHasErrors('delete');
        $this->put($url.'/'.$group->getKey(), ['name' => 'Team Updated', 'version' => $version])->assertSessionHasNoErrors();
        $this->put($url.'/'.$group->getKey(), ['name' => 'Stale Rename', 'version' => $version])->assertConflict();
        $this->assertSame('TEAM UPDATED', $mapping->fresh()->kelompok_ownergrup);
        $this->assertSame($before, $order->fresh()->getRawOriginal());
        $this->get(route('area.dashboard', ['tab' => 'owner-group']))->assertOk()
            ->assertViewHas('ownerGroups', fn ($data) => $data['totals']['TEAM UPDATED'] === 1);
        $this->get(route('priorities.monitoring', ['owner_group' => 'TEAM UPDATED']))->assertOk()
            ->assertViewHas('report', fn ($data) => $data['totals']['TEAM UPDATED'] === 1);

        $this->post('/logout')->assertRedirect();
        $this->get(route('public.dashboard', ['tab' => 'owner-group']))->assertOk()
            ->assertViewHas('ownerGroups', fn ($data) => $data['totals']['TEAM UPDATED'] === 1);
        $this->get(route('public.orders', ['owner_group' => 'TEAM UPDATED']))->assertOk()->assertViewHas('total', 1);

        $this->actingAs($this->area);
        $this->post($url, ['name' => 'Unused'])->assertSessionHasNoErrors();
        $unused = OwnerGroup::where('name', 'UNUSED')->sole();
        $this->delete($url.'/'.$unused->getKey(), ['version' => app(MasterDataService::class)->version($unused), 'confirmed' => 1])
            ->assertRedirect($url);
        $this->assertModelMissing($unused);
        $this->assertDatabaseHas('audit_logs', ['entity_type' => 'owner-groups', 'id_entity' => $unused->getKey(), 'action' => 'master_data.deleted']);
    }
}
