@php
    $est = $row['acomp'] + $row['ps'];
    $ratio = $row['re'] > 0 ? 100 * $row['ps'] / $row['re'] : null;
    $ratioLabel = match (true) {
        $ratio === null => '—',
        $ratio > 0 && $ratio < 0.01 => '<0,01%',
        default => number_format($ratio, $ratio > 0 && $ratio < 1 ? 2 : 0, ',', '.').'%',
    };
    $metrics = [
        're' => ['checkpoint-re', $row['re']],
        'acomp' => ['checkpoint-ps', $row['acomp']],
        'ps' => ['checkpoint-ps', $row['ps']],
        'est' => ['checkpoint-ps', $est],
        'one_day' => ['checkpoint-ods', $row['one_day']],
        'ratio' => ['checkpoint-ps', $ratioLabel],
    ];
    $ordersRoute = request()->routeIs('public.*') ? 'public.indihome-orders' : 'area.indihome-orders';
@endphp
<td class="checkpoint-label">{{ number_format($row['target'], 0, ',', '.') }}</td>
@foreach($metrics as $metric => [$class, $value])
    @php
        $label = \App\Services\IndihomeAreaDashboard::ORDER_METRICS[$metric].' · '.$scopeLabel;
        $formatted = is_int($value) ? number_format($value, 0, ',', '.') : $value;
    @endphp
    <td class="{{ $class }}">
        @if($installed && $formatted !== '—')
            <a class="checkpoint-order-link" href="{{ route($ordersRoute, $orderScope + ['metric' => $metric, 'report_date' => $reportDay->toDateString()]) }}"
                data-dashboard-orders data-modal-title="{{ $label }}" aria-haspopup="dialog"
                aria-controls="dashboard-order-dialog" aria-label="{{ $label }} · {{ $formatted }}">{{ $formatted }}</a>
        @else
            {{ $formatted }}
        @endif
    </td>
@endforeach
