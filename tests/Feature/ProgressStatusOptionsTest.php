<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\ProgressStatusOption;
use App\Models\WorkOrder;
use App\Services\MasterDataService;

class ProgressStatusOptionsTest extends OloTestCase
{
    public function test_area_manages_status_choices_and_orders_keep_the_original_label_after_edit_and_delete(): void
    {
        $this->pull([$this->row('UPDATE-NOTES', [14 => 'Review Order TSQ', 13 => 'STARTWORK'])]);
        $order = WorkOrder::sole();
        $type = 'progress-statuses';
        $index = route('master-data.index', $type);
        $store = route('master-data.store', $type);
        $name = 'Menunggu akses gedung';
        $this->actingAs($this->area)->get($index)->assertOk()->assertSee('Tambah Status Progress atau Kendala');
        $this->get(route('master-data.create', $type))->assertOk()->assertSee('name="name"', false);
        $this->post($store, ['name' => $name, 'base_category' => 'HOLD'])->assertSessionHasNoErrors()->assertRedirect();
        $status = ProgressStatusOption::where('name', $name)->sole();
        $this->get($index)->assertOk()->assertSee($name);
        $this->post($store, ['name' => strtolower($name), 'base_category' => 'HOLD'])->assertSessionHasErrors('name');

        $branchActor = $this->user();
        $branchActor->branches()->attach($this->branch);
        $this->actingAs($branchActor)->get($index)->assertForbidden();
        $this->post($store, ['name' => 'Tidak berhak'])->assertForbidden();
        $action = [$order, 'progress'];
        $this->get(route('work-orders.action.edit', $action))->assertOk()->assertSee($name);
        $update = route('work-orders.action.update', $action);
        $payload = ['revision' => 0, 'progress_category' => 'status:'.$status->getKey()];
        $this->patch($update, $payload)->assertSessionHasErrors('notes');
        $note = 'PIC meminta jadwal akses besok pagi.';
        $this->patch($update, $payload + ['notes' => $note])->assertSessionHasNoErrors()->assertRedirect(route('work-orders.show', $order));
        $this->assertSame($note, $order->events()->sole()->notes);
        $this->assertSame($name, $order->events()->sole()->new_progress_status_label);
        $this->assertSame($name, $order->fresh()->progressLabel());
        $this->assertSame('HOLD', $order->fresh()->progress_category);
        $this->assertSame($note, $order->issues()->sole()->description);
        $this->assertSame('BLOCKED', $order->fresh()->operational_status);
        $this->get(route('work-orders.index', ['jenis_pekerjaan' => 'all', 'modal' => 1]))->assertOk()->assertSee($name);

        $target = [$type, $status->getKey()];
        $version = app(MasterDataService::class)->version($status);
        $this->actingAs($this->area)->get(route('master-data.edit', $target))->assertOk()->assertSee($name);
        $this->put(route('master-data.update', $target), ['version' => $version, 'name' => 'Menunggu izin lokasi', 'base_category' => 'PERIZINAN'])
            ->assertSessionHasNoErrors()->assertRedirect();
        $this->get(route('master-data.confirm-delete', $target))->assertOk()->assertSee('Menunggu izin lokasi');
        $this->delete(route('master-data.destroy', $target), ['version' => $version, 'confirmed' => 1])->assertConflict();
        $this->delete(route('master-data.destroy', $target), ['version' => app(MasterDataService::class)->version($status->fresh()), 'confirmed' => 1])
            ->assertSessionHasNoErrors()->assertRedirect($index);
        $this->assertDatabaseMissing('progress_status_options', ['id_progress_status_options' => $status->getKey()]);
        $this->assertSame(3, AuditLog::where('entity_type', $type)->count());

        $this->actingAs($branchActor)->get(route('work-orders.show', $order))->assertOk()->assertSee($name)->assertSee($note);
        $this->get(route('work-orders.action.edit', $action))->assertOk()->assertDontSee('value="status:'.$status->getKey().'"', false);
        $payload['revision'] = 1;
        $this->patch($update, $payload + ['notes' => 'Pilihan lama.'])->assertSessionHasErrors('progress_category');
        $this->assertSame(1, $order->fresh()->revision);
        $this->patch($update, ['revision' => 1, 'progress_category' => 'INSTALASI', 'notes' => 'Akses tersedia.', 'resolve_issues' => 1])
            ->assertSessionHasNoErrors();
        $this->assertSame('RESOLVED', $order->issues()->sole()->status);
        $this->assertSame('INSTALASI', $order->fresh()->progressLabel());
    }

    public function test_existing_choices_can_be_renamed_and_removed(): void
    {
        $this->pull([$this->row('PRESET-STATUS', [14 => 'Review Order TSQ', 13 => 'STARTWORK'])]);
        $order = WorkOrder::sole();
        $status = ProgressStatusOption::where('preset_key', 'SURVEY')->sole();
        $target = ['progress-statuses', $status->getKey()];
        $this->actingAs($this->area);
        $this->put(route('master-data.update', $target), [
            'name' => 'Survei lokasi', 'base_category' => 'SURVEY', 'version' => app(MasterDataService::class)->version($status),
        ])->assertSessionHasNoErrors();
        $action = [$order, 'progress'];
        $this->get(route('work-orders.action.edit', $action))->assertOk()->assertSee('Survei lokasi');
        $this->patch(route('work-orders.action.update', $action), [
            'revision' => 0, 'progress_category' => 'SURVEY', 'notes' => 'Jadwal telah disepakati.',
        ])->assertSessionHasNoErrors();
        $this->assertSame('Survei lokasi', $order->fresh()->progressLabel());
        $this->assertSame('SURVEY', $order->fresh()->operational_status);

        $this->delete(route('master-data.destroy', $target), [
            'confirmed' => 1, 'version' => app(MasterDataService::class)->version($status->fresh()),
        ])->assertSessionHasNoErrors();
        $this->get(route('work-orders.action.edit', $action))->assertOk()->assertDontSee('value="SURVEY"', false);
        $this->patch(route('work-orders.action.update', $action), [
            'revision' => 1, 'progress_category' => 'SURVEY', 'notes' => 'Status sudah dihapus.',
        ])->assertSessionHasErrors('progress_category');
        $this->get(route('work-orders.show', $order))->assertOk()->assertSee('Survei lokasi');
    }
}
