@php($sync = $run->progressStatus())
<section class="panel gap-top" id="indihome-sync-progress" aria-labelledby="indihome-sync-progress-title"
    data-sync-poll="{{ request()->getBaseUrl().route('indihome.orders.sync-status', $run, false) }}"
    data-sync-job="{{ $run->getKey() }}" data-sync-kind="indihome">
    <div class="panel-head">
        <div>
            <h2 id="indihome-sync-progress-title">Progress Sync Data</h2>
            <p class="small muted">{{ $run->trigger === 'manual' ? 'Manual' : 'Auto' }} · {{ $run->created_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</p>
        </div>
    </div>
    <div class="panel-body">
        <progress max="100" value="{{ $sync['progress'] }}" aria-labelledby="indihome-sync-progress-title" style="width: 100%; accent-color: var(--primary)"></progress>
        <p data-poll-state role="status">{{ $sync['phase'] }} · {{ $sync['progress'] }}%</p>
        <p class="small muted" data-poll-notice>{{ $sync['notice'] }}</p>
        <p class="small muted" data-poll-error aria-live="polite"></p>
        <button type="button" class="button secondary compact-button" data-poll-retry hidden>Coba perbarui status</button>
    </div>
</section>
