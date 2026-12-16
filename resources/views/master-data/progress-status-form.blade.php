@extends('layouts.app')
@section('title', ($record->exists ? 'Edit' : 'Tambah').' '.$definition['label'])
@section('content')
<a class="back-link" href="{{ route('master-data.index', $masterType) }}">← Master Data · {{ $definition['label'] }}</a>
<div class="page-heading master-heading"><h1>{{ $record->exists ? 'Edit' : 'Tambah' }} {{ $definition['label'] }}</h1></div>
<section class="panel master-delete-panel">
    <form class="panel-body master-form" method="POST" action="{{ $record->exists ? route('master-data.update', [$masterType, $record->getKey()]) : route('master-data.store', $masterType) }}" data-loading="Menyimpan status…">
        @csrf
        @if($record->exists)
            @method('PUT')
            <input type="hidden" name="version" value="{{ old('version', $version) }}">
        @endif
        <label for="progress-status-name">Nama status</label>
        <input id="progress-status-name" name="name" value="{{ old('name', $record->name) }}" required maxlength="160" @if($errors->has('name')) aria-invalid="true" @endif>
        @error('name')<p class="master-field-error">{{ $message }}</p>@enderror
        <label for="progress-status-category">Kategori acuan</label>
        <select id="progress-status-category" name="base_category" required>
            <option value="">Pilih kategori acuan</option>
            @foreach($progressCategories as $category => $label)
                <option value="{{ $category }}" @selected(old('base_category', $record->base_category) === $category)>{{ $label }}</option>
            @endforeach
        </select>
        <p class="small muted">Kategori acuan menentukan apakah status dicatat sebagai progress atau kendala dan bagaimana order dihitung pada rekap.</p>
        @error('base_category')<p class="master-field-error">{{ $message }}</p>@enderror
        <div class="master-form-actions">
            <x-master-action :href="route('master-data.index', $masterType)" tooltip="Kembali ke daftar status">Batal</x-master-action>
            <x-master-action type="submit" tooltip="Simpan status" icon="check" variant="primary">Simpan</x-master-action>
        </div>
    </form>
</section>
@endsection
