@php
    $productFilters = array_replace($scopeFilters, $openProducts['filters']);
    $services = $openProducts['columns'];
@endphp

<section class="panel gap-top" aria-labelledby="open-products-title">
    <div class="panel-head dashboard-table-heading">
        <div>
            <h2 id="open-products-title">Mapping Order OPEN per Product Name / Layanan</h2>
            <p class="small muted">{{ number_format($openProducts['total']) }} order OPEN sesuai filter · Buka Region untuk melihat Branch.</p>
        </div>
        @if($openProducts['total'])
            <div class="dashboard-table-tools">
                <button type="button" class="button secondary compact-button" data-region-expand aria-pressed="false">Buka semua</button>
            </div>
        @endif
    </div>
    <div class="table-wrap dashboard-table-scroll" tabindex="0" role="region" aria-labelledby="open-products-title">
        <table class="dashboard-table open-product-table">
            <caption class="sr-only">Order OPEN per Region dan Branch dengan kolom untuk setiap Product Name / Layanan</caption>
            <thead>
                <tr>
                    <th scope="col" class="branch-sticky">Region / Branch</th>
                    @foreach($services as $service)
                        <th scope="col" class="numeric open-product-column">{{ $service['name'] }}</th>
                    @endforeach
                    <th scope="col" class="numeric total-cell">Grand Total</th>
                </tr>
            </thead>
            @forelse($openProducts['regions'] as $region)
                @php
                    $regionId = 'open-products-region-'.$loop->index;
                    $regionFilters = array_replace($productFilters, $region['filters']);
                @endphp
                <tbody>
                    <tr class="region-band">
                        <th scope="row" class="branch-sticky"><button type="button" class="region-toggle" data-region-toggle aria-expanded="false" aria-controls="{{ $regionId }}">
                            <span class="region-chevron" aria-hidden="true">›</span>
                            <span>{{ $region['name'] }}<small>{{ count($region['branches']) }} kelompok Branch</small></span>
                        </button></th>
                        @foreach($services as $key => $service)
                            <td class="numeric"><x-order-count :count="$region['counts'][$key] ?? 0" :filters="array_replace($regionFilters, $service['filters'])" :label="$region['name'].' · '.$service['name'].' · OPEN'"/></td>
                        @endforeach
                        <td class="numeric total-cell"><x-order-count :count="$region['total']" :filters="$regionFilters" :label="$region['name'].' · Total OPEN'"/></td>
                    </tr>
                </tbody>
                <tbody id="{{ $regionId }}" data-region-body hidden>
                    @foreach($region['branches'] as $branch)
                        @php($branchFilters = array_replace($regionFilters, $branch['filters']))
                        <tr>
                            <th scope="row" class="branch-sticky region-branch-name">{{ $branch['name'] }}</th>
                            @foreach($services as $key => $service)
                                <td class="numeric"><x-order-count :count="$branch['counts'][$key] ?? 0" :filters="array_replace($branchFilters, $service['filters'])" :label="$branch['name'].' · '.$service['name'].' · OPEN'"/></td>
                            @endforeach
                            <td class="numeric total-cell"><x-order-count :count="$branch['total']" :filters="$branchFilters" :label="$branch['name'].' · Total OPEN'"/></td>
                        </tr>
                    @endforeach
                </tbody>
            @empty
                <tbody><tr><td colspan="{{ count($services) + 2 }}"><div class="empty"><h3>Belum ada order OPEN dalam filter ini</h3><p>Ubah filter untuk melihat cakupan lainnya.</p></div></td></tr></tbody>
            @endforelse
            <tfoot>
                <tr>
                    <th scope="row" class="branch-sticky">Grand Total</th>
                    @foreach($services as $key => $service)
                        <td class="numeric"><x-order-count :count="$openProducts['totals'][$key]" :filters="array_replace($productFilters, $service['filters'])" :label="'Grand Total · '.$service['name'].' · OPEN'"/></td>
                    @endforeach
                    <td class="numeric total-cell"><x-order-count :count="$openProducts['total']" :filters="$productFilters" label="Grand Total OPEN per Layanan"/></td>
                </tr>
            </tfoot>
        </table>
    </div>
    <x-dashboard-note>Product Name mengikuti kolom layanan BIMA. Rekap memakai Mapping Order OPEN sesuai filter aktif. Order tanpa layanan masuk kolom Layanan belum terisi.</x-dashboard-note>
</section>
