@php
    $canSelect = !$isPublic && ($canUpdateProgress ?? false) && $progressOptions->isNotEmpty()
        && $orders->getCollection()->contains(fn ($order) => $area || !$order->terminal());
    $columnCount = 4 + (int) !$isPublic + (int) $canSelect;
    $branchOrdersById = $orders->getCollection()->groupBy(fn ($order) => $order->id_branches ?? 'unassigned');
@endphp

<section class="panel priority-monitor-panel priority-issues-panel gap-top" aria-labelledby="priority-issues-title" @unless($isPublic) data-bulk-progress-tools @endunless>
    <div class="panel-head priority-table-heading">
        <div>
            <h2 id="priority-issues-title">Order Kendala</h2>
            @if($orders->count())
                <p class="small muted">{{ $orders->firstItem() }}–{{ $orders->lastItem() }} dari {{ number_format($orders->total()) }} order · {{ $branchOrdersById->count() }} Branch di halaman ini</p>
            @endif
        </div>
        @if($orders->count() || (!$isPublic && ($canUpdateProgress ?? false)))
            <div class="priority-table-toolbar">
                @if(!$isPublic && ($canUpdateProgress ?? false))
                    <a class="button secondary compact-button" href="{{ route('priorities.monitoring.progress.numbers') }}">Tempel No WO</a>
                @endif
                @if($orders->count())
                    @unless($isPublic)
                        <button type="button" class="button secondary compact-button" data-copy-issue-page>Salin halaman</button>
                    @endunless
                    <button class="button secondary compact-button" type="button" data-region-expand aria-pressed="false"
                        title="Buka atau tutup seluruh Branch di halaman ini">Buka semua</button>
                @endif
            </div>
        @endif
    </div>

    @if(!$isPublic && $orders->count())
        <div class="priority-issues-actions">
            @if($canSelect)
                @include('work-orders.bulk-progress-form', ['bulkProgressUrl' => route('priorities.monitoring.progress')])
            @endif
            <p role="status" class="small muted priority-issues-feedback" data-issue-copy-status></p>
            <div data-issue-copy-fallback hidden>
                <label for="priority-issue-copy-text">Teks untuk disalin</label>
                <textarea id="priority-issue-copy-text" readonly rows="5"></textarea>
            </div>
        </div>
    @endif

    <div class="table-wrap dashboard-table-scroll priority-monitor-scroll priority-issues-scroll" tabindex="0" role="region" aria-labelledby="priority-issues-title">
        <table class="dashboard-table priority-issues-table">
            <caption class="sr-only">Order prioritas dengan update progress atau kendala aktif, dikelompokkan per Branch sesuai cakupan dan filter Anda</caption>
            <thead>
                <tr>
                    @if($canSelect)
                        <th scope="col" class="priority-issue-select">
                            <span class="sr-only">Pilih</span>
                            <input type="checkbox" data-select-issue-page aria-label="Pilih semua Work Order yang dapat diperbarui pada halaman ini">
                        </th>
                    @endif
                    <th scope="col" class="priority-issue-branch">Branch</th>
                    <th scope="col" class="priority-issue-number">No WO / TQ-SC-ID</th>
                    <th scope="col" class="priority-issue-bima">Status order</th>
                    <th scope="col">Update Progress/Kendala</th>
                    @unless($isPublic)
                        <th scope="col" class="priority-issue-copy">Salin</th>
                    @endunless
                </tr>
            </thead>
            @forelse($branchOrdersById as $branchOrders)
                @php
                    $branchId = 'priority-issue-branch-'.$loop->index;
                    $branchName = $branchOrders->first()->assignedBranch?->name ?? 'Belum ditugaskan';
                @endphp
                <tbody>
                    <tr class="region-band">
                        <th colspan="{{ $columnCount }}" scope="rowgroup">
                            <button class="region-toggle priority-issue-branch-toggle" type="button" data-region-toggle
                                aria-expanded="true" aria-controls="{{ $branchId }}">
                                <span class="region-chevron" aria-hidden="true">›</span>
                                <span>{{ $branchName }}</span>
                                <small>{{ $branchOrders->count() }} order di halaman ini</small>
                            </button>
                        </th>
                    </tr>
                </tbody>
                <tbody id="{{ $branchId }}">
                    @foreach($branchOrders as $order)
                        @php
                            $update = $isPublic ? null : $issueUpdates->get($order->getKey());
                            $hasNote = $update && filled($update['text']);
                        @endphp
                        <tr class="priority-issue-row" @if($hasNote) data-issue-copy-row @endif>
                            @if($canSelect)
                                <td class="priority-issue-select">
                                    @if($area || !$order->terminal())
                                        @include('work-orders.bulk-progress-checkbox')
                                    @endif
                                </td>
                            @endif
                            <td class="priority-issue-branch">{{ $branchName }}</td>
                            <td class="priority-issue-number">
                                @if($isPublic)
                                    <span class="mono strong">{{ $order->no_tq_sc_id }}</span>
                                @else
                                    <a class="mono strong" data-issue-number href="{{ route('work-orders.show', $order) }}"
                                        title="Detail Order {{ $order->no_tq_sc_id }}">{{ $order->no_tq_sc_id }}</a>
                                @endif
                            </td>
                            <td class="priority-issue-bima">
                                {{ filled($order->status_order) ? $order->status_order : 'Status BIMA belum tersedia' }}
                            </td>
                            <td class="priority-issue-update">
                                @if($isPublic)
                                    <span class="priority-issue-label">{{ $order->progressLabel() }}</span>
                                    <div class="small muted">Login untuk membaca catatan</div>
                                @else
                                    @if($update)
                                        <span class="priority-issue-label" data-issue-label>{{ $update['label'] }}</span>
                                    @endif
                                    <div @class(['priority-issue-note', 'muted' => !$hasNote]) data-issue-note>{{ $update['text'] ?? 'Catatan progress/kendala belum tersedia' }}</div>
                                @endif
                            </td>
                            @unless($isPublic)
                                <td class="priority-issue-copy">
                                    @if($hasNote)
                                        <button type="button" class="button secondary compact-button" data-copy-issue
                                            aria-label="Salin pembaruan WO {{ $order->no_tq_sc_id }}">Salin</button>
                                    @endif
                                </td>
                            @endunless
                        </tr>
                    @endforeach
                </tbody>
            @empty
                <tbody>
                    <tr>
                        <td colspan="{{ $columnCount }}">
                            <div class="empty">
                                <h3>{{ $orders->total() ? 'Tidak ada order di halaman ini.' : 'Belum ada order prioritas dengan update progress/kendala' }}</h3>
                                <p>Hasil mengikuti pilihan prioritas, cakupan akses dan filter Anda. Catatan tampil setelah Branch memperbarui progress atau mencatat kendala.</p>
                                @if($orders->total())
                                    <a href="{{ route($monitoringRoute, array_replace($filters, ['tab' => 'issues'])) }}">Kembali ke halaman pertama</a>
                                @endif
                            </div>
                        </td>
                    </tr>
                </tbody>
            @endforelse
            <tfoot>
                <tr>
                    <th colspan="{{ $columnCount - 1 }}" scope="row">Grand Total order dengan update · seluruh halaman</th>
                    <td class="numeric">{{ number_format($orders->total()) }}</td>
                </tr>
            </tfoot>
        </table>
    </div>
    <div class="panel-body">{{ $orders->links() }}</div>
</section>
