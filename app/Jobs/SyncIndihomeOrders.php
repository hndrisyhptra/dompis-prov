<?php

namespace App\Jobs;

use App\Models\IndihomeSyncRun;
use App\Models\User;
use App\Services\IndihomeSyncService;
use App\Services\Sheets\GoogleSheetsGateway;
use App\Services\Sheets\SheetException;
use Illuminate\Bus\UniqueLock;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Cache;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

class SyncIndihomeOrders implements ShouldQueue, ShouldBeUnique
{
    use Queueable;

    public int $uniqueFor = 900;

    public int $timeout = 240;

    public int $tries = 1;

    public bool $failOnTimeout = true;

    public ?int $runId = null;

    public function __construct(public ?int $actorId = null) {}

    public static function enqueue(?int $actorId = null): ?IndihomeSyncRun
    {
        $job = new self($actorId);
        $lock = new UniqueLock(app(Repository::class));
        if (! $lock->acquire($job)) {
            return IndihomeSyncRun::whereIn('state', ['queued', 'running'])->latest('id')->first();
        }

        $run = null;
        try {
            $run = IndihomeSyncRun::create(['id_users' => $actorId, 'trigger' => $actorId ? 'manual' : 'jadwal', 'state' => 'queued']);
            $job->runId = $run->id;
            Bus::dispatch($job);

            return $run;
        } catch (Throwable) {
            $lock->release($job);
            $run?->update(['state' => 'failed', 'error' => 'Permintaan sinkronisasi gagal masuk antrean.', 'finished_at' => now()]);

            return $run;
        }
    }

    public function handle(GoogleSheetsGateway $sheets, IndihomeSyncService $orders): void
    {
        if ($this->actorId === null && ! config('olo.indihome.auto_sync')) {
            $this->failed(null);
            return;
        }
        $actor = $this->actorId ? User::find($this->actorId) : null;
        if ($this->actorId !== null && ! $actor?->canSync()) {
            $this->fail(new RuntimeException('Akun pemicu sudah tidak memiliki akses sinkronisasi.'));
            return;
        }
        $run = $this->runId === null
            ? IndihomeSyncRun::create(['id_users' => $actor?->getKey(), 'trigger' => $actor ? 'manual' : 'jadwal', 'state' => 'running'])
            : IndihomeSyncRun::whereKey($this->runId)->where('state', 'queued')->first();
        if ($run === null) {
            return;
        }
        $this->runId = $run->id;
        $lock = Cache::lock('indihome-sync-processing', 300);
        if (! $lock->get()) {
            $this->fail(new RuntimeException('Sinkronisasi IndiHome lain sedang berjalan.'));
            return;
        }

        try {
            $run->update(['state' => 'running', 'stats' => ['progress' => 5, 'phase' => 'Membuka Google Sheets']]);
            $rows = $sheets->readIndihome(onPageRead: function (int $read, int $total) use ($run) {
                $run->update(['stats' => ['progress' => 5 + (int) floor(75 * $read / $total), 'phase' => 'Membaca dan memeriksa data']]);
            });
            $stats = $orders->import($rows, fn () => $run->update(['stats' => ['progress' => 85, 'phase' => 'Menyimpan data ke database']]));
            $run->update(['stats' => $stats, 'state' => $stats['rejected'] || $stats['duplicates'] ? 'partial' : 'success', 'finished_at' => now()]);
        } catch (Throwable $exception) {
            $message = $exception instanceof SheetException || $exception instanceof InvalidArgumentException
                ? $exception->getMessage() : 'Sinkronisasi IndiHome gagal. Periksa akses, format sheet dan worker antrean.';
            $run->update(['state' => 'failed', 'error' => $message, 'finished_at' => now()]);
            $this->fail(new RuntimeException($message));
        } finally {
            $lock->release();
        }
    }

    public function failed(?Throwable $exception): void
    {
        if ($this->runId !== null) {
            IndihomeSyncRun::whereKey($this->runId)->whereIn('state', ['queued', 'running'])->update([
                'state' => 'failed', 'finished_at' => now(), 'error' => 'Sinkronisasi berhenti sebelum selesai. Periksa worker antrean dan coba kembali.',
            ]);
        }
    }
}
