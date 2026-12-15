@php
    $matrixFilters = array_replace($scopeFilters, $report['filters'] ?? []);
    $columns = $report['columns'];
    $titleId = $matrixId.'-title';
@endphp

<section class="panel gap-top" aria-labelledby="{{ $titleId }}">
    <div class="panel-head dashboard-table-heading">
        <div>
            <h2 id="{{ $titleId }}">{{ $title }}</h2>
            <p class="small muted">{{ number_format($report['total']) }} order{{ $orderQualifier }} sesuai filter · Buka Region untuk melihat Branch.</p>
        </div>
        @if($report['total'])
            <div class="dashboard-table-tools">
                <button type="button" class="button secondary compact-button" data-region-expand aria-pressed="false">Buka semua</button>
            </div>
        @endif
    </div>
    <div class="table-wrap dashboard-table-scroll" tabindex="0" role="region" aria-labelledby="{{ $titleId }}">
        <table class="dashboard-table region-dimension-matrix {{ $tableClass }}">
            <caption class="sr-only">{{ $title }} per Region dan Branch</caption>
            <thead>
                <tr>
                    <th scope="col" class="branch-sticky">Region / Branch</th>
                    @foreach($columns as $column)
                        <th scope="col" class="numeric dimension-column">{{ $column['name'] }}</th>
                    @endforeach
                    <th scope="col" class="numeric total-cell">Grand Total</th>
                </tr>
            </thead>
            @forelse($report['regions'] as $region)
                @php
                    $regionId = $matrixId.'-region-'.$loop->index;
                    $regionFilters = array_replace($matrixFilters, $region['filters']);
                @endphp
                <tbody>
                    <tr class="region-band">
                        <th scope="row" class="branch-sticky"><button type="button" class="region-toggle" data-region-toggle aria-expanded="false" aria-controls="{{ $regionId }}">
                            <span class="region-chevron" aria-hidden="true">›</span>
                            <span>{{ $region['name'] }}<small>{{ count($region['branches']) }} kelompok Branch</small></span>
                        </button></th>
                        @foreach($columns as $key => $column)
                            <td class="numeric"><x-order-count :count="$region['counts'][$key] ?? 0" :filters="array_replace($regionFilters, $column['filters'])" :label="$region['name'].' · '.$column['name'].$orderQualifier"/></td>
                        @endforeach
                        <td class="numeric total-cell"><x-order-count :count="$region['total']" :filters="$regionFilters" :label="$region['name'].' · Total order'.$orderQualifier"/></td>
                    </tr>
                </tbody>
                <tbody id="{{ $regionId }}" data-region-body hidden>
                    @foreach($region['branches'] as $branch)
                        @php($branchFilters = array_replace($regionFilters, $branch['filters']))
                        <tr>
                            <th scope="row" class="branch-sticky region-branch-name">{{ $branch['name'] }}</th>
                            @foreach($columns as $key => $column)
                                <td class="numeric"><x-order-count :count="$branch['counts'][$key] ?? 0" :filters="array_replace($branchFilters, $column['filters'])" :label="$branch['name'].' · '.$column['name'].$orderQualifier"/></td>
                            @endforeach
                            <td class="numeric total-cell"><x-order-count :count="$branch['total']" :filters="$branchFilters" :label="$branch['name'].' · Total order'.$orderQualifier"/></td>
                        </tr>
                    @endforeach
                </tbody>
            @empty
                <tbody><tr><td colspan="{{ count($columns) + 2 }}"><div class="empty"><h3>Belum ada order{{ $orderQualifier }} dalam filter ini</h3><p>Ubah filter untuk melihat cakupan lainnya.</p></div></td></tr></tbody>
            @endforelse
            <tfoot>
                <tr>
                    <th scope="row" class="branch-sticky">Grand Total</th>
                    @foreach($columns as $key => $column)
                        <td class="numeric"><x-order-count :count="$report['totals'][$key] ?? 0" :filters="array_replace($matrixFilters, $column['filters'])" :label="'Grand Total · '.$column['name'].$orderQualifier"/></td>
                    @endforeach
                    <td class="numeric total-cell"><x-order-count :count="$report['total']" :filters="$matrixFilters" :label="'Grand Total'.$orderQualifier"/></td>
                </tr>
            </tfoot>
        </table>
    </div>
    <x-dashboard-note>{{ $note }}</x-dashboard-note>
</section>
