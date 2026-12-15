@extends('layouts.app')
@section('title', ($record->exists ? 'Edit' : 'Tambah').' Kelompok Owner Grup')
@section('content')
<a class="back-link" href="{{ route('master-data.index', $masterType) }}">← Master Data · Manage Owner Grup</a>
<div class="page-heading master-heading">
    <div><h1>{{ $record->exists ? 'Edit' : 'Tambah' }} Kelompok Owner Grup</h1>
        <p class="muted">{{ $record->exists ? 'Nama baru akan digunakan oleh seluruh mapping yang memakai kelompok ini.' : 'Kelompok baru dapat dipilih di Mapping Owner Grup.' }}</p>
    </div>
</div>
<section class="panel master-delete-panel">
    <form class="panel-body master-form" method="POST" action="{{ $record->exists ? route('master-data.update', [$masterType, $record->getKey()]) : route('master-data.store', $masterType) }}" data-loading="Menyimpan kelompok…">
        @csrf
        @if($record->exists)
            @method('PUT')
            <input type="hidden" name="version" value="{{ old('version', $version) }}">
        @endif
        <label for="owner-group-name">Nama kelompok *</label>
        <input id="owner-group-name" name="name" value="{{ old('name', $record->name) }}" required maxlength="80" autocapitalize="characters" @if($errors->has('name')) aria-invalid="true" @endif>
        @error('name')<p class="master-field-error">{{ $message }}</p>@enderror
        <div class="master-form-actions">
            <x-master-action :href="route('master-data.index', $masterType)" tooltip="Kembali ke daftar kelompok">Batal</x-master-action>
            <x-master-action type="submit" tooltip="Simpan kelompok Owner Grup" icon="check" variant="primary">Simpan</x-master-action>
        </div>
    </form>
</section>
@endsection
