@php
    $columns = collect($regionProgress['totals'])->mapWithKeys(fn ($count, $category) => [$category => [
        'name' => $category === '' ? 'Belum diisi' : $category,
        'selection' => ['progress_category' => $category === '' ? null : $category, 'progress_missing' => $category === '' ? 1 : null],
    ]]);
@endphp

<section class="panel priority-monitor-panel gap-top" aria-labelledby="priority-region-progress-title">
    <div class="panel-head priority-table-heading">
        <div>
            <h2 id="priority-region-progress-title">Kategori Progress per Region</h2>
            <p class="small muted">Jumlah Order Prioritas menurut kategori progress. Klik angka untuk membuka daftar order.</p>
        </div>
    </div>
    @if($regionProgress['total'])
        <div class="table-wrap priority-progress-region-scroll" tabindex="0" role="region" aria-labelledby="priority-region-progress-title">
            <table class="dashboard-table priority-progress-region-table" style="--progress-columns: {{ $columns->count() }}">
                <thead>
                    <tr>
                        <th scope="col">Region</th>
                        @foreach($columns as $column)
                            <th class="numeric" scope="col">{{ $column['name'] }}</th>
                        @endforeach
                        <th class="numeric total-cell" scope="col">Grand Total</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($regionProgress['regions'] as $region)
                        <tr>
                            <th scope="row">{{ $region['name'] }}</th>
                            @foreach($columns as $category => $column)
                                <td class="numeric">
                                    <x-priority-count :count="$region['counts'][$category] ?? 0" :filters="$filters"
                                        :selection="$region['selection'] + $column['selection']" :label="$region['name'].' · '.$column['name']"/>
                                </td>
                            @endforeach
                            <td class="numeric total-cell">
                                <x-priority-count :count="$region['total']" :filters="$filters" :selection="$region['selection']" :label="$region['name'].' · total'"/>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <th scope="row">Grand Total</th>
                        @foreach($columns as $category => $column)
                            <td class="numeric">
                                <x-priority-count :count="$regionProgress['totals'][$category]" :filters="$filters" :selection="$column['selection']" :label="$column['name'].' · seluruh hasil filter'"/>
                            </td>
                        @endforeach
                        <td class="numeric total-cell">
                            <x-priority-count :count="$regionProgress['total']" :filters="$filters" label="Seluruh prioritas sesuai filter"/>
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>
    @else
        <div class="panel-body">@include('priorities.empty')</div>
    @endif
</section>
