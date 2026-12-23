@extends('layouts.app')
@section('title', 'Work Orders IndiHome')
@section('content')
<div class="page-heading">
    <div>
        <h1>Work Orders IndiHome</h1>
        <p class="muted">Monitoring order dari Google Sheets</p>
    </div>
    @can('sync')
        @if($installed)
            <div class="form-actions">
                <button type="button" class="button secondary" id="indihome-sync-history-open" aria-haspopup="dialog" aria-controls="indihome-sync-history-dialog">Sync History</button>
                @if($configured)
                    <form method="POST" action="{{ route('indihome.orders.sync') }}" data-confirm-skip data-loading="Mengirim permintaan…">
                        @csrf
                        <button type="submit" class="button primary"><x-icon name="sync"/> Sync Data</button>
                    </form>
                @endif
            </div>
        @endif
    @endcan
</div>
@include('work-orders.service-tabs', ['indihome' => true])

@if(!$installed)
    <div class="notice gap-top">Tabel monitoring IndiHome belum tersedia. Modul siap digunakan setelah migrasi dipasang.</div>
@else
    @can('sync')
        @if(!$configured)
            <div class="notice gap-top">Spreadsheet dan nama tab sumber IndiHome belum dikonfigurasi.</div>
        @endif
        @if($currentRun && $currentRun->progressStatus()['active'])
            @include('indihome.sync-progress', ['run' => $currentRun])
        @endif
    @endcan
    <section class="panel gap-top" aria-labelledby="indihome-order-list">
        <div class="panel-head dashboard-table-heading">
            <div><h2 id="indihome-order-list">Daftar order</h2><p class="small muted">{{ number_format($orders->total()) }} order sesuai filter</p></div>
        </div>
        <form class="filters" method="GET" data-loading="Memuat order…">
            <div><label for="indihome-q">Cari nomor order</label><input id="indihome-q" name="q" maxlength="191" value="{{ $filters['q'] ?? '' }}" placeholder="WONUM, SC Order No, atau ID tiket"></div>
            <div><label for="indihome-region">Region</label><select id="indihome-region" name="region"><option value="">Semua Region</option>@foreach($regions as $region)<option value="{{ $region->getKey() }}" @selected((string) ($filters['region'] ?? '') === (string) $region->getKey())>{{ $region->name }}</option>@endforeach</select></div>
            <div><label for="indihome-branch">Branch</label><select id="indihome-branch" name="branch"><option value="">Semua Branch</option>@foreach($branches as $branch)<option value="{{ $branch->getKey() }}" @selected((string) ($filters['branch'] ?? '') === (string) $branch->getKey())>{{ $branch->name }}</option>@endforeach</select></div>
            <div><label for="indihome-service-area">Service Area / STO</label><select id="indihome-service-area" name="service_area"><option value="">Semua Service Area</option>@foreach($serviceAreas as $area)<option value="{{ $area->getKey() }}" @selected((string) ($filters['service_area'] ?? '') === (string) $area->getKey())>{{ $area->workzone }} · {{ $area->name }}</option>@endforeach</select></div>
            <div><label for="indihome-status">Status</label><select id="indihome-status" name="status"><option value="">Semua status</option>@foreach($statuses as $status)<option value="{{ $status }}" @selected(($filters['status'] ?? null) === $status)>{{ $status }}</option>@endforeach</select></div>
            <button type="submit" class="button secondary">Terapkan</button>
            <a class="button secondary" href="{{ route('indihome.orders.index') }}">Reset</a>
        </form>
        <div class="table-wrap" tabindex="0" role="region" aria-labelledby="indihome-order-list">
            <table class="orders-table">
                <thead><tr>
                    <th scope="col">WONUM / SC Order No</th><th scope="col">Jenis order / Paket</th>
                    <th scope="col">Branch</th><th scope="col">STO</th>
                    <th scope="col">Status / Task</th><th scope="col">Dibuat / Update status</th>
                </tr></thead>
                <tbody>
                    @forelse($orders as $order)
                        <tr>
                            <td><strong class="mono">{{ $order->wonum }}</strong><div class="small muted">{{ $order->scorderno ?? '—' }}</div></td>
                            <td>{{ $order->crmordertype ?? '—' }}<div class="small muted">{{ $order->package_name ?? $order->product ?? '—' }}</div></td>
                            <td>{{ $order->assignedBranch?->name ?? 'Belum ditugaskan' }}</td>
                            @php($serviceArea = $stos->get(mb_strtoupper(trim($order->sto ?? ''))))
                            <td>
                                {{ $serviceArea?->workzone ?? $order->sto ?? '—' }}
                                @if($serviceArea)<div class="small muted">{{ $serviceArea->name }}</div>@endif
                            </td>
                            <td><span class="badge">{{ $order->status ?? 'Belum tersedia' }}</span><div class="small muted">{{ $order->status_task ?? '—' }}</div></td>
                            <td>{{ $order->datecreated ?? '—' }}<div class="small muted">{{ $order->statusdate ?? '—' }}</div></td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><div class="empty"><h3>Belum ada order sesuai filter</h3></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($orders->hasPages())<div class="panel-body">{{ $orders->links() }}</div>@endif
    </section>

    @can('sync')
        <dialog id="indihome-sync-history-dialog" class="dashboard-order-dialog" aria-labelledby="indihome-sync-history">
            <div class="panel-head">
                <h2 id="indihome-sync-history">Riwayat Sinkronisasi</h2>
                <form method="dialog">
                    <button type="submit" class="button secondary" autofocus>Tutup</button>
                </form>
            </div>
            <div class="table-wrap" tabindex="0" role="region" aria-labelledby="indihome-sync-history">
                <table>
                    <thead><tr><th scope="col">Waktu WIB</th><th scope="col">Trigger</th><th scope="col">Status</th><th scope="col">Hasil</th></tr></thead>
                    <tbody>
                        @forelse($runs as $run)
                            @php($sync = $run->progressStatus())
                            <tr>
                                <td>{{ $run->created_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }}</td>
                                <td>{{ ['manual' => 'Manual', 'jadwal' => 'Auto'][$run->trigger] ?? '—' }}</td>
                                <td><span class="badge">{{ $sync['phase'] }}</span></td>
                                <td>
                                    @if(in_array($run->state, ['success', 'partial'], true))
                                        @if($sync['success_rate'] !== null)
                                            <strong>{{ number_format($sync['success_rate'], 1, ',', '.') }}% berhasil</strong><br>
                                        @endif
                                        {{ $run->stats['new'] }} baru · {{ $run->stats['updated'] }} berubah · {{ $run->stats['unchanged'] }} sama ·
                                        {{ $run->stats['duplicates'] }} duplikat · {{ $run->stats['rejected'] }} ditolak · {{ $run->stats['unassigned'] }} belum ditugaskan
                                    @else
                                        {{ $run->error ?? ($sync['progress'].'%') }}
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4"><div class="empty"><h3>Belum ada sinkronisasi</h3></div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </dialog>
        <script>
            document.getElementById('indihome-sync-history-open').addEventListener('click', () => {
                document.getElementById('indihome-sync-history-dialog').showModal();
            });
        </script>
    @endcan
@endif
@endsection
