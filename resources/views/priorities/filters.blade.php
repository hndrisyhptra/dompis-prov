@php
    $publicPriorityFilters = request()->routeIs('public.priorities');
    $isMonitoring = request()->routeIs('priorities.monitoring', 'public.priorities');
    $priorityFilterRoute = $publicPriorityFilters ? 'public.priorities' : ($isMonitoring ? 'priorities.monitoring' : 'priorities.index');
@endphp
<form class="filters" method="GET" data-loading="Memuat prioritas…">
    @if($isMonitoring)<input type="hidden" name="tab" value="{{ $activeTab }}">@endif
    <div><label for="priority-q">Cari order</label><input id="priority-q" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="191" placeholder="{{ $publicPriorityFilters ? 'Task atau status BIMA…' : 'No WO, SID atau pelanggan…' }}"></div>
    <div><label for="priority-branch">Branch</label><select id="priority-branch" name="branch"><option value="">{{ $area ? 'Seluruh Branch' : 'Semua Branch saya' }}</option>@foreach($branches as $branch)<option value="{{ $branch->getKey() }}" @selected((string)($filters['branch'] ?? '')===(string)$branch->getKey())>{{ $branch->name }}</option>@endforeach</select></div>
    @if($area)<div><label class="check" for="priority-unassigned"><input type="checkbox" id="priority-unassigned" name="unassigned" value="1" @checked(!empty($filters['unassigned']))>Hanya belum ditugaskan</label></div>@endif
    @if(!$area)<div><label for="priority-source">Sumber prioritas</label><select id="priority-source" name="source">@foreach(['all'=>'Area & Branch','area'=>'Prioritas Area','branch'=>'Prioritas Branch'] as $value=>$label)<option value="{{ $value }}" @selected(($filters['source'] ?? 'all')===$value)>{{ $label }}</option>@endforeach</select></div>@endif
    <div><label for="priority-owner">Owner Group</label><select id="priority-owner" name="owner_group"><option value="">Semua Owner Group</option>@foreach([...\App\Models\OwnerGroup::names(),'unmapped'] as $group)<option value="{{ $group }}" @selected(($filters['owner_group'] ?? '')===$group)>{{ \App\Services\PriorityMonitoringService::ownerLabel($group) }}</option>@endforeach</select></div>
    <div><label for="priority-state">Status monitoring</label><select id="priority-state" name="state">@foreach(['all'=>'Semua status','outstanding'=>'Perlu tindak lanjut','issues'=>'Kendala aktif','waiting_bima'=>'Menunggu BIMA','closed'=>'Progress CLOSE'] as $key=>$label)<option value="{{ $key }}" @selected(($filters['state'] ?? 'all')===$key)>{{ $label }}</option>@endforeach</select></div>
    @if(request()->routeIs('priorities.index'))<div><label for="priority-sort">Urutkan</label><select id="priority-sort" name="sort">@foreach(['selected'=>'Prioritas terbaru','age'=>'Order tertua','updated'=>'Update terbaru'] as $key=>$label)<option value="{{ $key }}" @selected(($filters['sort'] ?? 'selected')===$key)>{{ $label }}</option>@endforeach</select></div>@endif
    @foreach(['bima_status','bima_task','bima_status_missing','bima_task_missing','region','without_region','progress_category','progress_missing'] as $field)@if(isset($filters[$field]))<input type="hidden" name="{{ $field }}" value="{{ $filters[$field] }}">@endif @endforeach
    <button class="button secondary" type="submit">Terapkan</button><a class="button secondary" href="{{ route($priorityFilterRoute, $isMonitoring ? ['tab' => $activeTab] : []) }}" title="Hapus seluruh filter">Reset</a>
</form>
@if(isset($filters['bima_status']) || isset($filters['bima_status_missing']) || isset($filters['bima_task']) || isset($filters['bima_task_missing']))
<div class="panel-body small muted">Filter rincian BIMA: {{ $filters['bima_status'] ?? (!empty($filters['bima_status_missing']) ? 'Status belum tersedia' : 'Semua status') }} · {{ $filters['bima_task'] ?? (!empty($filters['bima_task_missing']) ? 'Task belum tersedia' : 'Semua task') }}. <a href="{{ route($priorityFilterRoute, \Illuminate\Support\Arr::except($filters,['bima_status','bima_status_missing','bima_task','bima_task_missing'])) }}">Hapus filter rincian</a></div>
@endif
@if(isset($filters['region']) || !empty($filters['without_region']) || isset($filters['progress_category']) || !empty($filters['progress_missing']))
    @php($priorityRegion = isset($filters['region']) ? $branches->firstWhere('region_id', (int) $filters['region'])?->region?->name : null)
    <div class="panel-body small muted">
        {{ !empty($filters['without_region']) ? 'Tanpa Region' : ($priorityRegion ?? (isset($filters['region']) ? 'Region terpilih' : 'Semua Region')) }}
        · {{ !empty($filters['progress_missing']) ? 'Progress belum diisi' : ($filters['progress_category'] ?? 'Semua kategori progress') }}.
        <a href="{{ route($priorityFilterRoute, \Illuminate\Support\Arr::except($filters, ['region', 'without_region', 'progress_category', 'progress_missing'])) }}">Hapus filter Region dan kategori</a>
    </div>
@endif
