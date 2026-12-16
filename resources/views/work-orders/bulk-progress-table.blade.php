@php
    $area = auth()->user()->role->areaScope();
    $canSelect = $progressOptions->isNotEmpty() && $orders->getCollection()->contains(fn ($order) => $area || !$order->terminal());
@endphp
<div data-bulk-progress-tools>
    @if($canSelect)
        <div class="panel-body">
            @include('work-orders.bulk-progress-form', ['bulkProgressUrl' => route('work-orders.bulk-progress'), 'expandBulkForm' => true])
        </div>
    @elseif($orders->count())
        <div class="panel-body"><p class="small muted">Tidak ada order yang bisa diperbarui atau pilihan status yang tersedia.</p></div>
    @endif
    <div class="table-wrap">
        <table class="orders-table">
            <thead><tr>
                @if($canSelect)<th scope="col"><span class="sr-only">Pilih</span><input type="checkbox" data-select-issue-page aria-label="Pilih semua Work Order yang dapat diperbarui pada halaman ini"></th>@endif
                <th scope="col">No WO / TQ-SC-ID</th><th scope="col">Branch</th><th scope="col">Status Progress</th>
            </tr></thead>
            <tbody>
                @forelse($orders as $order)
                    <tr>
                        @if($canSelect)
                            <td>
                                @if($area || !$order->terminal())
                                    @include('work-orders.bulk-progress-checkbox')
                                @endif
                            </td>
                        @endif
                        <td><a class="mono strong" href="{{ route('work-orders.show', $order) }}">{{ $order->no_tq_sc_id }}</a></td>
                        <td>{{ $order->assignedBranch?->name ?? 'Belum ditugaskan' }}</td>
                        <td>{{ $order->progressLabel() }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3">Belum ada Work Order sesuai filter.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
