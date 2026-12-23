@php($sync = $run->progressStatus())
<section class="panel gap-top" id="indihome-sync-progress" aria-labelledby="indihome-sync-progress-title"
    data-status-url="{{ route('indihome.orders.sync-status', $run) }}">
    <div class="panel-head">
        <div>
            <h2 id="indihome-sync-progress-title">Progress Sync Data</h2>
            <p class="small muted">{{ $run->trigger === 'manual' ? 'Manual' : 'Auto' }} · {{ $run->created_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</p>
        </div>
    </div>
    <div class="panel-body">
        <progress max="100" value="{{ $sync['progress'] }}" aria-labelledby="indihome-sync-progress-title" style="width: 100%; accent-color: var(--primary)"></progress>
        <p data-sync-stage role="status">{{ $sync['phase'] }} · {{ $sync['progress'] }}%</p>
        <p class="small muted" data-sync-result></p>
    </div>
</section>
    <script>
        (() => {
            const panel = document.getElementById('indihome-sync-progress');
            const bar = panel.querySelector('progress');
            const stage = panel.querySelector('[data-sync-stage]');
            const result = panel.querySelector('[data-sync-result]');
            async function poll() {
                try {
                    const response = await fetch(panel.dataset.statusUrl, {
                        headers: { Accept: 'application/json' },
                        cache: 'no-store',
                        signal: AbortSignal.timeout(10000),
                    });
                    if ([401, 403, 404].includes(response.status)) {
                        result.textContent = 'Status sinkronisasi tidak dapat diakses. Muat ulang halaman untuk memeriksa sesi Anda.';
                        return;
                    }
                    if (!response.ok) throw new Error('Status unavailable');
                    const status = await response.json();
                    if (!status.active) {
                        panel.hidden = true;
                        window.location.reload();
                        return;
                    }
                    const nextStage = `${status.phase} · ${status.progress}%`;
                    bar.value = status.progress;
                    if (stage.textContent !== nextStage) stage.textContent = nextStage;
                    result.textContent = '';
                } catch {
                    result.textContent = 'Status belum dapat dimuat. Mencoba kembali…';
                }
                setTimeout(poll, 5000);
            }
            setTimeout(poll, 2000);
        })();
    </script>
