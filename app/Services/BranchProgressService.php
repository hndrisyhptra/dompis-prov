<?php

namespace App\Services;

use App\Enums\ProgressCategory;
use App\Models\AuditLog;
use App\Models\ProgressDescription;
use App\Models\User;
use App\Models\WorkOrder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class BranchProgressService
{
    public function update(User $actor, WorkOrder $workOrder, array $data): void
    {
        DB::transaction(function () use ($actor, $workOrder, $data) {
            $order = WorkOrder::lockForUpdate()->findOrFail($workOrder->getKey());
            $actor = $actor->fresh();
            Gate::forUser($actor)->authorize('update', $order);
            abort_unless($order->revision === (int) $data['revision'], 409, 'Progress sudah berubah. Muat ulang sebelum menyimpan.');
            if (isset($data['progress_category'])) {
                $this->updateCategory($actor, $order, $data);
                $this->releasePsPriority($order, $actor);

                return;
            }
            $target = $data['operational_status'];
            abort_if($order->terminal() && ! $actor->role->areaScope(), 403, 'Koreksi order yang sudah ditutup memerlukan Admin Area.');
            abort_if(in_array($order->operational_status, ['COMPLETED', 'CANCELLED']) && ! $actor->role->areaScope(), 403, 'Pembukaan kembali status akhir memerlukan otorisasi Area.');
            abort_if(in_array($target, ['COMPLETED', 'CANCELLED']) && ! $actor->role->areaScope(), 403, 'Verifikasi akhir memerlukan otorisasi Area.');
            abort_if($target === 'COMPLETED' && $order->issues()->where('status', 'OPEN')->exists(), 422, 'Selesaikan kendala aktif sebelum verifikasi complete.');
            abort_if($target === 'COMPLETED' && ! in_array($order->operational_status, ['FIELD_DONE', 'PENDING_VALIDATION', 'COMPLETED']), 422, 'Verifikasi complete hanya setelah pekerjaan lapangan selesai.');
            $old = $order->operational_status;
            if ($old === $target) {
                $this->releasePsPriority($order, $actor);

                return;
            }
            $revision = $order->revision + 1;
            $category = match ($target) {
                'SURVEY' => 'SURVEY', 'COMPLETED' => 'CLOSE', 'CANCELLED' => 'CANCEL', default => null
            };
            $oldCategory = $order->progress_category;
            $order->update(['progress_category' => $category, 'branch_completed_at' => $target === 'COMPLETED' ? ($order->branch_completed_at ?? now()) : null, 'operational_status' => $target, 'revision' => $revision, 'last_progress_at' => now(),
                'field_done_at' => in_array($target, ['FIELD_DONE', 'PENDING_VALIDATION', 'COMPLETED']) ? ($order->field_done_at ?? now()) : null,
                'verified_at' => $target === 'COMPLETED' ? now() : null,
                'verification_status' => $target === 'COMPLETED' ? 'VERIFIED' : 'UNVERIFIED']);
            $order->events()->create(['id_users' => $actor->getKey(), 'old_status' => $old, 'new_status' => $target, 'old_progress_category' => $oldCategory, 'new_progress_category' => $category, 'revision' => $revision, 'notes' => $data['notes']]);
            AuditLog::create(['id_users' => $actor->getKey(), 'action' => 'progress.changed', 'entity_type' => 'work_order', 'id_entity' => $order->getKey(),
                'metadata' => ['old' => $old, 'new' => $target, 'revision' => $revision]]);
            $this->releasePsPriority($order, $actor);
        }, 3);
    }

    private function releasePsPriority(WorkOrder $order, User $actor): void
    {
        if ($order->isPsEligible()) {
            app(PriorityOrderService::class)->releaseForPs($order, $actor, 'branch_progress');
        }
    }

    private function updateCategory(User $actor, WorkOrder $order, array $data): void
    {
        $category = ProgressCategory::from($data['progress_category']);
        $oldCategory = $order->progress_category;
        if (isset($data['workflow_mode']) && $order->terminal() && ! $actor->role->areaScope()) {
            abort_unless($data['workflow_mode'] === 'close' && $oldCategory === 'CLOSE' && $category === ProgressCategory::Close, 403, 'Koreksi order yang sudah ditutup memerlukan Admin Area.');
        }
        abort_if($order->terminal() && $oldCategory !== $category->value && ! $actor->role->areaScope(), 403, 'Koreksi order yang sudah ditutup memerlukan Admin Area.');
        $notes = trim($data['notes']);
        if (isset($data['progress_description_id'])) {
            $description = ProgressDescription::available() ? ProgressDescription::find($data['progress_description_id']) : null;
            if (! $description) {
                throw ValidationException::withMessages(['progress_description_id' => 'Keterangan ini sudah tidak tersedia. Pilih keterangan lain atau lanjutkan dengan catatan saja.']);
            }
            $notes = $description->name."\n".$notes;
        }
        $isIssue = $category === ProgressCategory::Kendala || ($data['workflow_mode'] ?? null) === 'issue';
        $resolved = false;
        if (! empty($data['resolve_issues'])) {
            if ($isIssue) {
                throw ValidationException::withMessages(['resolve_issues' => 'Pilih progress setelah kendala selesai untuk mengonfirmasi penyelesaian.']);
            }
            foreach ($order->issues()->where('status', 'OPEN')->lockForUpdate()->get() as $issue) {
                $issue->update(['status' => 'RESOLVED', 'resolved_at' => now(), 'resolution' => $notes]);
                AuditLog::create(['id_users' => $actor->getKey(), 'action' => 'issue.resolved', 'entity_type' => 'wo_issue', 'id_entity' => $issue->getKey(),
                    'metadata' => ['id_work_orders' => $order->getKey(), 'origin' => 'progress']]);
                $resolved = true;
            }
        }
        if (in_array($category, [ProgressCategory::Close, ProgressCategory::CloseOnDesk], true) && $order->issues()->where('status', 'OPEN')->exists()) {
            throw ValidationException::withMessages(['progress_category' => 'Selesaikan kendala aktif sebelum menutup order.']);
        }
        $needsIssue = $isIssue && ! $order->issues()->where('status', 'OPEN')->exists();
        if (! $resolved && ! $needsIssue && $oldCategory === $category->value && $order->events()->first()?->notes === $notes) {
            return;
        }
        $oldStatus = $order->operational_status;
        $revision = $order->revision + 1;
        $verified = $order->verification_status === 'VERIFIED' && $category->complete();
        $order->update([
            'progress_category' => $category->value,
            'operational_status' => $verified ? 'COMPLETED' : ($isIssue && $category !== ProgressCategory::Cancel ? 'BLOCKED' : $category->operationalStatus()),
            'branch_completed_at' => $category->complete() ? ($order->branch_completed_at ?? now()) : null,
            'field_done_at' => $category->complete() ? ($order->field_done_at ?? now()) : null,
            'verification_status' => $verified ? 'VERIFIED' : 'UNVERIFIED',
            'verified_at' => $verified ? $order->verified_at : null,
            'revision' => $revision, 'last_progress_at' => now(),
        ]);
        $order->events()->create(['id_users' => $actor->getKey(), 'old_status' => $oldStatus, 'new_status' => $order->operational_status,
            'old_progress_category' => $oldCategory, 'new_progress_category' => $category->value, 'revision' => $revision, 'notes' => $notes]);
        if ($needsIssue) {
            $issue = $order->issues()->create(['id_users' => $actor->getKey(), 'category' => $category === ProgressCategory::Perizinan ? 'PERMIT' : 'OTHER', 'description' => $notes, 'pic' => mb_substr($actor->name, 0, 120)]);
            AuditLog::create(['id_users' => $actor->getKey(), 'action' => 'issue.opened', 'entity_type' => 'wo_issue', 'id_entity' => $issue->getKey(), 'metadata' => ['id_work_orders' => $order->getKey(), 'origin' => 'progress_kendala']]);
        }
        if ($isIssue && ! $needsIssue) {
            $issue = $order->issues()->where('status', 'OPEN')->firstOrFail();
            $note = $issue->notes()->create(['id_users' => $actor->getKey(), 'note' => $notes]);
            AuditLog::create(['id_users' => $actor->getKey(), 'action' => 'issue.note_added', 'entity_type' => 'wo_issue_note', 'id_entity' => $note->getKey(),
                'metadata' => ['id_wo_issues' => $issue->getKey(), 'id_work_orders' => $order->getKey(), 'origin' => 'progress']]);
        }
        AuditLog::create(['id_users' => $actor->getKey(), 'action' => 'progress.changed', 'entity_type' => 'work_order', 'id_entity' => $order->getKey(),
            'metadata' => ['old_category' => $oldCategory, 'new_category' => $category->value, 'revision' => $revision]]);
    }
}
