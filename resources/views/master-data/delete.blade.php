@extends('layouts.app')
@section('title', 'Hapus '.$definition['label'])
@section('content')
<a class="back-link" href="{{ route('master-data.index', $masterType) }}">← Master Data · {{ $definition['label'] }}</a>
<div class="page-heading master-heading"><div><div class="eyebrow">Konfirmasi penghapusan</div><h1>Hapus {{ $definition['label'] }}</h1><p class="muted">Periksa identitas dan penggunaan data sebelum melanjutkan.</p></div></div>
<section class="panel master-delete-panel"><div class="panel-body"><dl class="meta-list"><div><dt>{{ $definition['code_label'] ?? 'Kode' }}</dt><dd class="mono">{{ $record->{$definition['code']} }}</dd></div>@if(!in_array($masterType, ['owner-groups', 'progress-descriptions'], true))<div><dt>{{ $definition['value_label'] ?? 'Nama' }}</dt><dd>{{ $record->{$definition['value'] ?? 'name'} }}</dd></div>@endif</dl>
@if($usage)<div class="notice warning"><strong>Data masih digunakan dan tidak dapat dihapus.</strong><ul>@foreach($usage as $label=>$count)<li>{{ $label }}: {{ number_format($count) }} referensi</li>@endforeach</ul></div><p class="small muted">Lepaskan atau sesuaikan referensi yang terkait terlebih dahulu. Penghapusan tidak memindahkan order atau menghapus penugasan user.</p>
@else<div class="notice">{{ match ($masterType) {
    'progress-descriptions' => 'Keterangan akan dihapus dari daftar pilihan. Catatan yang telah tersimpan tetap tampil di riwayat order.',
    'owner-groups' => 'Kelompok ini belum digunakan. Penghapusan akan dicatat dalam audit.',
    'mapping-orders', 'mapping-owner-groups' => 'Mapping ini belum digunakan. Nilai sebelum penghapusan tetap tercatat dalam audit.',
    default => 'Penghapusan akan memeriksa ulang seluruh referensi, lalu mengarsipkan data jika tidak digunakan.',
} }}</div>@endif
<form method="POST" action="{{ route('master-data.destroy', [$masterType,$record->getKey()]) }}" data-loading="Menghapus data…">@csrf @method('DELETE')<input type="hidden" name="version" value="{{ $version }}"><label class="check"><input type="checkbox" name="confirmed" value="1" required @disabled((bool)$usage)> Saya sudah memeriksa data yang akan dihapus.</label><div class="form-actions"><x-master-action :href="route('master-data.edit', [$masterType,$record->getKey()])" tooltip="Kembali ke form edit tanpa menghapus data">Batal</x-master-action><x-master-action type="submit" :tooltip="$usage ? 'Data masih digunakan dan tidak dapat dihapus' : 'Konfirmasi penghapusan data ini'" icon="trash" variant="master-delete-button" :disabled="(bool)$usage">Hapus {{ $definition['label'] }}</x-master-action></div></form></div></section>
@endsection
