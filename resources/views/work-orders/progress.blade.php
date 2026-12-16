@php
$activeIssues = $order->issues->where('status', 'OPEN');
$locked = $order->terminal() && !auth()->user()->role->areaScope();
$initialCategory = $mode === 'close' ? 'CLOSE' : (array_key_exists($order->progress_category ?? '', $definition['categories']) ? $order->progress_category : '');
$selectedCategory = old('progress_category', $initialCategory);
$deviceComplete = collect(array_keys(\App\Services\WorkOrderDeviceService::FIELDS))->filter(fn($field) => trim($order->$field ?? '') !== '')->count();
@endphp
@if($locked)<div class="notice success small">Order sudah ditutup. Anda tetap dapat menambahkan catatan tanpa mengubah status atau tanggal penyelesaian.</div>@endif
@if($mode === 'close')
<div class="notice small"><strong>Penutupan instalasi lapangan</strong><p>Gunakan CLOSE setelah instalasi dan pengujian lapangan selesai. Close belum tentu PS.</p><dl class="meta-list"><div><dt>Kendala aktif</dt><dd>{{ $activeIssues->count() ? $activeIssues->count().' perlu diselesaikan' : 'Tidak ada' }}</dd></div><div><dt>Data perangkat</dt><dd>{{ $deviceComplete }}/6 terisi @can('editDevices',$order) · <a href="{{ route('work-orders.show',$order) }}#order-devices">Lengkapi perangkat</a>@endcan</dd></div></dl><details><summary>Lihat 14 status BIMA untuk PS</summary><ul class="ps-rule-list">@foreach(\App\Support\PsEligibility::STATUSES as $psStatus)<li>{{ $psStatus }}</li>@endforeach</ul></details><p class="small muted">PS harian mengikuti TGL PS BIMA.</p></div>
@endif
<form method="POST" action="{{ route('work-orders.action.update',[$order,$mode]) }}" data-loading="Menyimpan pembaruan…">
@csrf @method('PATCH')<input type="hidden" name="revision" value="{{ old('revision',$order->revision) }}">
<label for="progress_category">{{ $mode === 'close' ? 'Status Progress' : 'Status Progress atau Kendala' }}</label>
<select id="progress_category" name="progress_category" required @if($errors->has('progress_category')) aria-invalid="true" @endif>
@if($mode === 'progress')
    <option value="">Pilih status</option>
    <optgroup label="Progress">
        @foreach(\App\Support\WorkOrderActions::PROGRESS_CATEGORIES as $value => $label)
            <option value="{{ $value }}" @selected($selectedCategory === $value)>{{ $label }}</option>
        @endforeach
    </optgroup>
    <optgroup label="Kendala">
        @foreach(\App\Support\WorkOrderActions::ISSUE_CATEGORIES as $value => $label)
            <option value="{{ $value }}" data-issue-category @selected($selectedCategory === $value)>{{ $label }}</option>
        @endforeach
    </optgroup>
@else
    <option value="CLOSE" selected>CLOSE</option>
@endif
</select>
@error('progress_category')<p class="master-field-error">{{ $message }}</p>@enderror
@if($progressDescriptions->isNotEmpty())
    <label for="progress-description">Keterangan <span class="muted">· opsional</span></label>
    <select id="progress-description" name="progress_description_id" @if($errors->has('progress_description_id')) aria-invalid="true" @endif>
        <option value="">Pilih keterangan</option>
        @foreach($progressDescriptions as $id => $description)
            <option value="{{ $id }}" @selected((string) old('progress_description_id') === (string) $id)>{{ $description }}</option>
        @endforeach
    </select>
@endif
@error('progress_description_id')<p class="master-field-error">{{ $message }}</p>@enderror
<label for="progress-notes">{{ $mode === 'close' ? 'Ringkasan penyelesaian' : 'Detail / Catatan Progress dan Kendala' }}</label>
<textarea id="progress-notes" name="notes" required maxlength="2000" placeholder="{{ $mode === 'close' ? 'Tuliskan hasil instalasi dan pengujian lapangan…' : 'Tuliskan perkembangan pekerjaan atau kendala dan tindak lanjutnya…' }}" @if($errors->has('notes')) aria-invalid="true" @endif>{{ old('notes') }}</textarea>
@error('notes')<p class="master-field-error">{{ $message }}</p>@enderror
@if($activeIssues->isNotEmpty())
    <div class="gap-top" @if($mode === 'progress') data-progress-resolution @endif>
        <label class="check"><input type="checkbox" name="resolve_issues" value="1" @checked(old('resolve_issues')) @required($mode === 'close')> Seluruh kendala aktif sudah selesai</label>
        <p class="small muted">Centang jika kendala selesai dan tuliskan hasil penyelesaiannya pada catatan.</p>
    </div>
@endif
@error('resolve_issues')<p class="master-field-error">{{ $message }}</p>@enderror
@if($mode === 'progress' && \App\Services\Boq\BoqImportService::available())
<input type="hidden" data-boq-next-value><section class="notice gap-top" data-jt-boq-options @if($selectedCategory !== 'JT') hidden @endif><strong>RAB / BOQ · opsional</strong><p>Progress JT dapat disimpan tanpa BOQ. Upload sekarang, atau pilih Skip dulu dan unggah dari Detail Order saat RAB/BOQ sudah jadi.</p><div class="row gap-top"><button class="button primary" type="submit" name="boq_next" value="upload" @disabled($selectedCategory !== 'JT')>Simpan JT &amp; Upload RAB/BOQ</button><button class="button secondary" type="submit" name="boq_next" value="skip" @disabled($selectedCategory !== 'JT')>Simpan JT · Skip dulu</button></div></section>
@endif
<div class="form-actions progress-save-bar gap-top"><a class="button secondary" href="{{ route('work-orders.show',$order) }}" title="Kembali tanpa menyimpan">Batal</a><button class="button primary" type="submit" data-normal-progress-save>{{ $locked ? 'Tambahkan catatan' : ($mode === 'close' ? 'Konfirmasi CLOSE' : 'Simpan pembaruan') }}</button></div>
</form>
@include('work-orders.issue-history')
@if($mode === 'close' && auth()->user()->role->areaScope() && in_array($order->operational_status,['FIELD_DONE','PENDING_VALIDATION']) && $order->verification_status !== 'VERIFIED')<details class="gap-top"><summary>Verifikasi penyelesaian oleh Area</summary><form method="POST" action="{{ route('work-orders.progress',$order) }}" data-loading="Memverifikasi…">@csrf @method('PATCH')<input type="hidden" name="revision" value="{{ $order->revision }}"><input type="hidden" name="operational_status" value="COMPLETED"><label for="verification-notes">Catatan verifikasi</label><textarea id="verification-notes" name="notes" required maxlength="2000"></textarea><button type="submit" class="button secondary gap-top">Verifikasi selesai</button></form></details>@endif
