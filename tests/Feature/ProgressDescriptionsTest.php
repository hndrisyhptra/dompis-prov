<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\ProgressDescription;
use App\Models\WorkOrder;
use App\Services\MasterDataService;

class ProgressDescriptionsTest extends OloTestCase
{
    public function test_area_manages_descriptions_and_branch_notes_keep_a_copy_after_edit_and_delete(): void
    {
        $this->pull([$this->row('UPDATE-NOTES', [14 => 'Review Order TSQ', 13 => 'STARTWORK'])]);
        $order = WorkOrder::sole();
        $type = 'progress-descriptions';
        $index = route('master-data.index', $type);
        $store = route('master-data.store', $type);
        $name = 'Menunggu akses gedung';
        $this->actingAs($this->area)->get($index)->assertOk()->assertSee('Tambah Keterangan Update Progress');
        $this->get(route('master-data.create', $type))->assertOk()->assertSee('name="name"', false);
        $this->post($store, ['name' => $name])->assertSessionHasNoErrors()->assertRedirect();
        $description = ProgressDescription::sole();
        $this->get($index)->assertOk()->assertSee($name);
        $this->post($store, ['name' => strtolower($name)])->assertSessionHasErrors('name');

        $branchActor = $this->user();
        $branchActor->branches()->attach($this->branch);
        $this->actingAs($branchActor)->get($index)->assertForbidden();
        $this->post($store, ['name' => 'Tidak berhak'])->assertForbidden();
        $action = [$order, 'progress'];
        $this->get(route('work-orders.action.edit', $action))->assertOk()->assertSee($name);
        $update = route('work-orders.action.update', $action);
        $payload = ['revision' => 0, 'progress_category' => 'HOLD', 'progress_description_id' => $description->getKey()];
        $this->patch($update, $payload)->assertSessionHasErrors('notes');
        $note = 'PIC meminta jadwal akses besok pagi.';
        $this->patch($update, $payload + ['notes' => $note])->assertSessionHasNoErrors()->assertRedirect(route('work-orders.show', $order));
        $this->assertSame($name."\n".$note, $order->events()->sole()->notes);
        $this->assertSame($name."\n".$note, $order->issues()->sole()->description);
        $this->assertSame('BLOCKED', $order->fresh()->operational_status);

        $target = [$type, $description->getKey()];
        $version = app(MasterDataService::class)->version($description);
        $this->actingAs($this->area)->get(route('master-data.edit', $target))->assertOk()->assertSee($name);
        $this->put(route('master-data.update', $target), ['version' => $version, 'name' => 'Menunggu izin lokasi'])
            ->assertSessionHasNoErrors()->assertRedirect();
        $this->get(route('master-data.confirm-delete', $target))->assertOk()->assertSee('Menunggu izin lokasi');
        $this->delete(route('master-data.destroy', $target), ['version' => $version, 'confirmed' => 1])->assertConflict();
        $this->delete(route('master-data.destroy', $target), ['version' => app(MasterDataService::class)->version($description->fresh()), 'confirmed' => 1])
            ->assertSessionHasNoErrors()->assertRedirect($index);
        $this->assertDatabaseEmpty('progress_descriptions');
        $this->assertSame(3, AuditLog::where('entity_type', $type)->count());

        $this->actingAs($branchActor)->get(route('work-orders.show', $order))->assertOk()->assertSee($name)->assertSee($note);
        $this->get(route('work-orders.action.edit', $action))->assertOk()->assertDontSee('name="progress_description_id"', false);
        $payload['revision'] = 1;
        $this->patch($update, $payload + ['notes' => 'Pilihan lama.'])->assertSessionHasErrors('progress_description_id');
        $this->assertSame(1, $order->fresh()->revision);
        $this->patch($update, ['revision' => 1, 'progress_category' => 'INSTALASI', 'notes' => 'Akses tersedia.', 'resolve_issues' => 1])
            ->assertSessionHasNoErrors();
        $this->assertSame('RESOLVED', $order->issues()->sole()->status);
    }
}
