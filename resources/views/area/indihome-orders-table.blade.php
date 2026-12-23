<div class="panel-body dashboard-order-meta">
    <div>
        <strong>{{ number_format($orders->total(), 0, ',', '.') }} order</strong>
        <p class="small muted">{{ $day }} · WIB · Halaman {{ $orders->currentPage() }} dari {{ $orders->lastPage() }}</p>
        @if($metric === 'ratio')
            <p class="small muted">PS/RE HI = jumlah order COMPWORK pada tanggal laporan ÷ RE HI × 100%. Daftar mencakup order PS dan RE HI.</p>
        @endif
    </div>
</div>
<div class="table-wrap dashboard-dialog-table" tabindex="0" aria-label="Daftar Work Order IndiHome">
    <table class="dashboard-table">
        <thead><tr><th>WONUM</th><th>SC Order No</th><th>Branch / STO</th><th>Status</th><th>Tanggal RE</th>@if($provisioningList)<th>Tanggal PI Awal</th>@endif<th>Tanggal status</th></tr></thead>
        <tbody>
            @forelse($orders as $order)
                <tr>
                    <td class="mono"><strong>{{ $order->wonum }}</strong></td>
                    <td class="mono">{{ $order->scorderno ?? '—' }}</td>
                    <td>{{ $order->branch }}<div class="small muted">{{ $order->sto ?? '—' }}</div></td>
                    <td>{{ $order->status }}</td>
                    <td>{{ $order->datecreated ?? '—' }}</td>
                    @if($provisioningList)<td>{{ $order->tgl_pi_awal }}</td>@endif
                    <td>{{ $order->statusdate ?? '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="{{ $provisioningList ? 7 : 6 }}"><div class="empty"><h3>Belum ada order untuk pilihan ini</h3></div></td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="panel-body dashboard-order-pagination" data-order-list-url="{{ $listUrl }}">
    @if($orders->previousPageUrl())<a class="button secondary" data-order-page href="{{ $orders->previousPageUrl() }}">Sebelumnya</a>@endif
    @if($orders->hasMorePages())<a class="button secondary" data-order-page href="{{ $orders->nextPageUrl() }}">Berikutnya</a>@endif
</div>
