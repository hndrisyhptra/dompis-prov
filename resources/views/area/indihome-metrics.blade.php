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
@endphp
<td class="checkpoint-label">{{ number_format($row['target'], 0, ',', '.') }}</td>
@foreach($metrics as $metric => [$class, $value])
    <td class="{{ $class }}">
        @include('area.indihome-order-link', ['formatted' => is_int($value) ? number_format($value, 0, ',', '.') : $value])
    </td>
@endforeach
