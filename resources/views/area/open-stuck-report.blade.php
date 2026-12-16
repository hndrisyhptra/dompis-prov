@php
    $report = $openStuckReport;
    $columns = $report['totals']['unknown'] ? $report['columns'] : array_diff_key($report['columns'], ['unknown' => true]);
    $reportFilters = array_replace($scopeFilters, ['open_stuck_report' => 1]);
@endphp
<section class="panel gap-top" aria-labelledby="open-stuck-report-title">
    <div class="panel-head dashboard-table-heading">
        <div>
            <h2 id="open-stuck-report-title">OPEN &amp; STUCK per Umur Order</h2>
            <p class="small muted">Umur dari Date Modified · Acuan {{ \Carbon\CarbonImmutable::parse($report['date'])->format('d/m/Y') }} WIB · {{ $report['workbook'] ? 'Snapshot workbook BIMA' : 'Data Work Orders' }}</p>
        </div>
        @if($report['total'])
            <div class="dashboard-table-tools">
                <button type="button" class="button secondary compact-button" data-region-expand aria-pressed="false">Buka semua</button>
            </div>
        @endif
    </div>
    <div class="table-wrap dashboard-table-scroll" tabindex="0" role="region" aria-labelledby="open-stuck-report-title">
        <table class="dashboard-table mapping-order-table">
            <thead><tr>
                <th scope="col" class="branch-sticky">Mapping / Region / Branch</th>
                @foreach($columns as $label)<th scope="col" class="numeric">{{ $label }}</th>@endforeach
                <th scope="col" class="numeric total-cell">Grand Total</th>
            </tr></thead>
            @foreach($report['sections'] as $status => $section)
                @php
                    $statusFilters = $reportFilters + ['mapping_order' => $status];
                @endphp
                <tbody>
                    <tr class="region-band">
                        <th scope="row" class="branch-sticky">{{ $status }}</th>
                        @foreach($columns as $bucket => $label)
                            <td class="numeric"><x-order-count :count="$section['counts'][$bucket]" :filters="$statusFilters + ['aging_bucket' => $bucket, 'aging_on' => $report['date']]" :label="$status.' · '.$label"/></td>
                        @endforeach
                        <td class="numeric total-cell"><x-order-count :count="$section['total']" :filters="$statusFilters" :label="$status.' · Total'"/></td>
                    </tr>
                </tbody>
                @foreach($section['regions'] as $region)
                    @php
                        $bodyId = 'open-stuck-'.strtolower($status).'-region-'.$loop->index;
                        $regionFilters = array_replace($statusFilters, $region['filters']);
                        $rowLabel = $status.' · '.$region['name'];
                    @endphp
                    <tbody>
                        <tr>
                            <th scope="row" class="branch-sticky region-branch-name">
                                <button type="button" class="region-toggle" data-region-toggle aria-expanded="false" aria-controls="{{ $bodyId }}">
                                    <span class="region-chevron" aria-hidden="true">›</span>{{ $region['name'] }}
                                </button>
                            </th>
                            @foreach($columns as $bucket => $label)
                                <td class="numeric"><x-order-count :count="$region['counts'][$bucket]" :filters="$regionFilters + ['aging_bucket' => $bucket, 'aging_on' => $report['date']]" :label="$rowLabel.' · '.$label"/></td>
                            @endforeach
                            <td class="numeric total-cell"><x-order-count :count="$region['total']" :filters="$regionFilters" :label="$rowLabel.' · Total'"/></td>
                        </tr>
                    </tbody>
                    <tbody id="{{ $bodyId }}" data-region-body hidden>
                        @foreach($region['branches'] as $branch)
                            @php
                                $branchFilters = array_replace($regionFilters, $branch['filters']);
                                $branchLabel = $rowLabel.' · '.$branch['name'];
                            @endphp
                            <tr>
                                <th scope="row" class="branch-sticky region-branch-name">{{ $branch['name'] }}</th>
                                @foreach($columns as $bucket => $label)
                                    <td class="numeric"><x-order-count :count="$branch['counts'][$bucket]" :filters="$branchFilters + ['aging_bucket' => $bucket, 'aging_on' => $report['date']]" :label="$branchLabel.' · '.$label"/></td>
                                @endforeach
                                <td class="numeric total-cell"><x-order-count :count="$branch['total']" :filters="$branchFilters" :label="$branchLabel.' · Total'"/></td>
                            </tr>
                        @endforeach
                    </tbody>
                @endforeach
            @endforeach
            <tfoot><tr>
                <th scope="row" class="branch-sticky">Grand Total</th>
                @foreach($columns as $bucket => $label)
                    <td class="numeric"><x-order-count :count="$report['totals'][$bucket]" :filters="$reportFilters + ['mapping_order' => 'open_stuck', 'aging_bucket' => $bucket, 'aging_on' => $report['date']]" :label="'OPEN & STUCK · '.$label"/></td>
                @endforeach
                <td class="numeric total-cell"><x-order-count :count="$report['total']" :filters="$reportFilters + ['mapping_order' => 'open_stuck']" label="Grand Total OPEN &amp; STUCK"/></td>
            </tr></tfoot>
        </table>
    </div>
    <x-dashboard-note>{{ $report['workbook'] ? 'Kategori dan Regional mengikuti Work Orders di workbook. Rincian Branch mengikuti penugasan di aplikasi. Nomor WO dihitung sesuai cakupan dan filter aplikasi.' : 'Rekap memakai Mapping Order aplikasi dengan pilihan produk workbook. Regional mengikuti penugasan Branch. Order tanpa Date Modified tampil di kolom Tanggal belum terisi.' }}</x-dashboard-note>
</section>
