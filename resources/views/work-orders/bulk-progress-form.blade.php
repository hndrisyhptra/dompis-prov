<details class="gap-bottom" @if(($expandBulkForm ?? false) || $errors->any()) open @endif>
    <summary>Update Progress Massal <span class="small muted" data-issue-selection-count></span></summary>
    <form id="priority-progress-form" class="gap-top" method="POST" action="{{ $bulkProgressUrl }}"
        data-loading="Menyimpan pembaruan…" data-confirm-title="Simpan pembaruan massal"
        data-confirm-message="{{ isset($numberToken) ? 'Terapkan status dan catatan ini ke '.$ready.' Work Order yang siap?' : 'Status dan catatan yang sama akan diterapkan ke seluruh Work Order terpilih.' }}">
        @csrf
        @method('PATCH')
        @if(isset($numberToken))
            <input type="hidden" name="token" value="{{ $numberToken }}">
            <textarea name="original_numbers" hidden>{{ $numbers }}</textarea>
            <p class="small muted">Status dan catatan ini akan diterapkan ke {{ $ready }} Work Order yang siap.</p>
        @else
            <p class="small muted">Centang Work Order pada halaman ini untuk menerapkan status dan catatan yang sama.</p>
            @foreach(['orders', 'orders.*'] as $field)
                @if($message = $errors->first($field))<p class="master-field-error">{{ $message }}</p>@endif
            @endforeach
        @endif
        <label for="priority-progress-category">Status Progress atau Kendala</label>
        <select id="priority-progress-category" name="progress_category" required>
            <option value="">Pilih status</option>
            @foreach(['Progress' => \App\Support\WorkOrderActions::PROGRESS_CATEGORIES, 'Kendala' => \App\Support\WorkOrderActions::ISSUE_CATEGORIES] as $group => $categories)
                <optgroup label="{{ $group }}">
                    @foreach($progressOptions as $value => $option)
                        @if(isset($categories[$option->base_category]))
                            <option value="{{ $value }}" @if($group === 'Kendala') data-issue-category @endif @selected(old('progress_category') === $value)>{{ $option->name }}</option>
                        @endif
                    @endforeach
                </optgroup>
            @endforeach
        </select>
        @error('progress_category')<p class="master-field-error">{{ $message }}</p>@enderror
        <label for="priority-progress-notes">Catatan Progress / Kendala</label>
        <textarea id="priority-progress-notes" name="notes" rows="3" required maxlength="2000">{{ old('notes') }}</textarea>
        @error('notes')<p class="master-field-error">{{ $message }}</p>@enderror
        <label class="check gap-top" data-bulk-issue-resolution>
            <input type="checkbox" name="resolve_issues" value="1" @checked(old('resolve_issues'))>
            Selesaikan semua kendala aktif pada Work Order terpilih
        </label>
        @error('resolve_issues')<p class="master-field-error">{{ $message }}</p>@enderror
        <div class="row gap-top"><button type="submit" class="button primary" @unless(isset($numberToken)) data-save-bulk-progress @endunless>Simpan pembaruan massal</button></div>
    </form>
</details>
