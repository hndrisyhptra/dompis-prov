@extends('layouts.app')
@section('title', ($record->exists ? 'Edit' : 'Tambah').' '.$definition['label'])
@section('content')
<a class="back-link" href="{{ route('master-data.index', $masterType) }}">← Master Data · {{ $definition['label'] }}</a>
<div class="page-heading master-heading"><h1>{{ $record->exists ? 'Edit' : 'Tambah' }} {{ $definition['label'] }}</h1></div>
<section class="panel master-delete-panel">
    <form class="panel-body master-form" method="POST" action="{{ $record->exists ? route('master-data.update', [$masterType, $record->getKey()]) : route('master-data.store', $masterType) }}" data-loading="Menyimpan keterangan…">
        @csrf
        @if($record->exists)
            @method('PUT')
            <input type="hidden" name="version" value="{{ old('version', $version) }}">
        @endif
        <label for="progress-description-name">Keterangan</label>
        <input id="progress-description-name" name="name" value="{{ old('name', $record->name) }}" required maxlength="160" @if($errors->has('name')) aria-invalid="true" @endif>
        @error('name')<p class="master-field-error">{{ $message }}</p>@enderror
        <div class="master-form-actions">
            <x-master-action :href="route('master-data.index', $masterType)" tooltip="Kembali ke daftar keterangan">Batal</x-master-action>
            <x-master-action type="submit" tooltip="Simpan keterangan update progress" icon="check" variant="primary">Simpan</x-master-action>
        </div>
    </form>
</section>
@endsection
