@extends('layouts.app')
@section('title', 'Update Progress Massal lewat No WO')
@section('content')
@php
    $backUrl = $priorityOnly ? route('priorities.monitoring', ['tab' => 'issues']) : route('work-orders.index', ['jenis_pekerjaan' => 'all']);
    $previewUrl = route($priorityOnly ? 'priorities.monitoring.progress.preview' : 'work-orders.bulk-progress.preview');
    $bulkProgressUrl = route($priorityOnly ? 'priorities.monitoring.progress' : 'work-orders.bulk-progress');
@endphp
<div class="page-heading">
    <div>
        <h1>Update Progress Massal lewat No WO</h1>
        <p class="muted">{{ $priorityOnly ? 'Order Kendala di Monitoring Order Prioritas' : 'Work Order sesuai akses Anda' }}</p>
    </div>
    <a class="button secondary" href="{{ $backUrl }}">Kembali ke {{ $priorityOnly ? 'Order Kendala' : 'Work Orders' }}</a>
</div>

<div class="priority-bulk-layout">
    <section class="panel">
        <div class="panel-head"><h2>Masukkan No WO</h2><span class="badge">Maksimal 50</span></div>
        <form class="panel-body" method="POST" action="{{ $previewUrl }}" data-confirm-skip data-loading="Memeriksa daftar…">
            @csrf
            <label for="progress-numbers">No WO / TQ-SC-ID</label>
            <p class="small muted" id="progress-numbers-help">Tempel nomor dari Excel, satu per baris atau dipisahkan tab, koma, atau titik koma. Nomor harus sama persis, termasuk nol di depan.</p>
            <textarea class="mono priority-bulk-input" id="progress-numbers" name="numbers" rows="10" maxlength="10000"
                required aria-describedby="progress-numbers-help" @error('numbers') aria-invalid="true" @enderror>{{ old('numbers', old('original_numbers', $numbers)) }}</textarea>
            @error('numbers')<p class="master-field-error">{{ $message }}</p>@enderror
            <div class="row gap-top"><button class="button primary" type="submit">Periksa daftar</button></div>
        </form>
    </section>

    <section class="panel" data-bulk-progress-tools>
        <div class="panel-head"><h2>Periksa dan simpan</h2></div>
        @error('token')<p class="panel-body master-field-error">{{ $message }}</p>@enderror
        @if($rows === null)
            @foreach(['progress_category', 'notes', 'resolve_issues'] as $field)
                @if($message = $errors->first($field))<p class="panel-body master-field-error">{{ $message }}</p>@endif
            @endforeach
        @endif
        @if($rows !== null)
            <div class="panel-body">
                <p class="strong" role="status">{{ $ready }} siap diperbarui · {{ count($rows) - $ready }} dilewati</p>
                @if($token)<p class="small muted">Pratinjau berlaku 15 menit. Perubahan hanya diterapkan pada baris Siap.</p>@endif
            </div>
            <div class="table-wrap">
                <table class="priority-bulk-table">
                    <thead><tr><th scope="col">No WO / TQ-SC-ID</th><th scope="col">Branch</th><th scope="col">Status saat ini</th><th scope="col">Hasil</th></tr></thead>
                    <tbody>
                        @foreach($rows as $row)
                            <tr>
                                <td class="mono">{{ $row['number'] }}</td>
                                <td>{{ $row['branch'] ?? '—' }}</td>
                                <td>{{ $row['progress'] ?? '—' }}</td>
                                <td><span @class(['badge', 'good' => $row['state'] === 'ready'])>{{ [
                                    'ready' => 'Siap', 'missing' => 'Tidak ditemukan dalam cakupan',
                                    'duplicate' => 'Duplikat input', 'ambiguous' => 'Nomor ambigu', 'closed' => 'Order sudah ditutup',
                                ][$row['state']] }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if($token)
                <div class="panel-body">
                    @include('work-orders.bulk-progress-form', ['numberToken' => $token, 'expandBulkForm' => true])
                </div>
            @endif
        @else
            <div class="empty">
                <h3>Daftar No WO belum diperiksa</h3>
                <p>Klik Periksa daftar untuk melihat order yang siap diperbarui.</p>
            </div>
        @endif
    </section>
</div>
@endsection
