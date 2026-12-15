@php($publicFragment = request()->routeIs('public.orders'))
<div class="panel-body dashboard-order-meta"><div><strong>{{ number_format($orders->total()) }} order</strong><p class="small muted">Halaman {{ $orders->currentPage() }} dari {{ $orders->lastPage() }} · {{ $publicFragment ? 'Masuk untuk membuka detail order.' : 'Pilih Detail untuk membuka order.' }}</p></div></div>
<div class="table-wrap dashboard-dialog-table" tabindex="0" aria-label="Daftar order hasil pilihan dashboard">
    <table class="dashboard-table"><thead><tr><th class="branch-sticky">No WO</th><th>Branch / STO</th><th>Nama OLO</th><th>Status Progress</th><th>Status BIMA</th><th>Aksi</th></tr></thead><tbody>
    @forelse($orders as $order)
        <tr><td class="mono branch-sticky">{{ $publicFragment ? '—' : $order->no_tq_sc_id }}</td><td>{{ $order->assignedBranch?->name ?? 'Belum terpetakan' }}<div class="small muted">{{ $publicFragment ? '—' : ($order->sto ?: '—') }}</div></td><td>{{ $publicFragment ? '—' : ($order->nama_olo ?: '—') }}</td><td>{{ $order->progressLabel() }}</td><td>{{ $order->status_order ?: '—' }}</td><td>@if($publicFragment)<a class="button secondary compact-button" href="{{ route('login') }}">Login</a>@else<a class="button secondary compact-button" href="{{ route('work-orders.show', $order) }}" title="Detail Order {{ $order->no_tq_sc_id }}" aria-label="Detail Order {{ $order->no_tq_sc_id }}"><x-icon name="eye"/>Detail</a>@endif</td></tr>
    @empty
        <tr><td colspan="6"><div class="empty"><h3>Belum ada order untuk pilihan ini</h3><p>Data dapat berubah setelah pembaruan atau import. Tutup modal untuk memilih kategori lain.</p></div></td></tr>
    @endforelse
    </tbody></table>
</div>
<div class="panel-body dashboard-order-pagination" data-order-list-url="{{ $listUrl }}">
    @if($orders->previousPageUrl())<a class="button secondary" data-order-page href="{{ $orders->previousPageUrl() }}">Sebelumnya</a>@endif
    @if($orders->hasMorePages())<a class="button secondary" data-order-page href="{{ $orders->nextPageUrl() }}">Berikutnya</a>@endif
</div>
