<?php

namespace App\Jobs;

use App\Models\IndihomeSyncRun;
use App\Models\User;
use App\Services\IndihomeSyncService;
use App\Services\Sheets\GoogleSheetsGateway;
use App\Services\Sheets\SheetException;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

class SyncIndihomeOrders implements ShouldQueue, ShouldBeUnique
{
    use Queueable;

    public int $uniqueFor = 900;

    public int $timeout = 240;

    public int $tries = 1;

    public function __construct(public ?int $actorId = null) {}

    public function handle(GoogleSheetsGateway $sheets, IndihomeSyncService $orders): void
    {
        if ($this->actorId === null && ! config('olo.indihome.auto_sync')) {
            return;
        }
        $actor = $this->actorId ? User::find($this->actorId) : null;
        if ($this->actorId !== null && ! $actor?->canSync()) {
            return;
        }
        $run = IndihomeSyncRun::create(['id_users' => $actor?->getKey(), 'trigger' => $actor ? 'manual' : 'jadwal', 'state' => 'running']);
        try {
            $stats = $orders->import($sheets->readIndihome());
            $run->update(['stats' => $stats, 'state' => $stats['rejected'] || $stats['duplicates'] ? 'partial' : 'success', 'finished_at' => now()]);
        } catch (Throwable $exception) {
            $message = $exception instanceof SheetException || $exception instanceof InvalidArgumentException
                ? $exception->getMessage() : 'Sinkronisasi IndiHome gagal. Periksa akses, format sheet dan worker antrean.';
            $run->update(['state' => 'failed', 'error' => $message, 'finished_at' => now()]);
            $this->fail(new RuntimeException($message));
        }
    }
}
