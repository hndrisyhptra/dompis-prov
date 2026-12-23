@extends(request()->routeIs('public.*') ? 'layouts.public-monitoring' : 'layouts.app')
@section('title', 'Dashboard Area')
@section('content')
@php($dashboardRoute = request()->routeIs('public.*') ? 'public.dashboard' : 'area.dashboard')
<div class="dashboard-page">
    <div class="page-heading area-heading">
        <div><h1>Dashboard Area</h1></div>
        @unless(request()->routeIs('public.*'))
            <a class="button primary" href="{{ route('indihome.orders.index') }}">Lihat order IndiHome</a>
        @endunless
    </div>
    @include('area.service-tabs', ['activeService' => 'indihome'])
    <div class="area-context">
        <span>{{ $reportDay->locale('id')->translatedFormat('l, d F Y') }} · WIB</span>
    </div>
    @if(!$installed)
        <div class="notice gap-top">Tabel monitoring IndiHome belum tersedia.</div>
    @elseif($lastSourceDay === null || $reportDay->toDateString() > $lastSourceDay)
        <div class="notice gap-top">
            Belum ada pembaruan status untuk tanggal laporan ini pada data yang tersinkronisasi.
            @if($lastSourceDay)
                <a href="{{ route($dashboardRoute, ['dashboard_service' => 'indihome', 'report_date' => $lastSourceDay]) }}">Lihat tanggal data terakhir ({{ $lastSourceDay }})</a>.
            @endif
        </div>
    @endif
    <section class="panel gap-top" aria-labelledby="indihome-checkpoint-title">
        <div class="panel-head dashboard-table-heading">
            <h2 id="indihome-checkpoint-title">Dashboard Check Point PS TSEL Area 3 Jawa Bali</h2>
        </div>
        <form method="get" class="filters">
            <input type="hidden" name="dashboard_service" value="indihome">
            <div><label for="indihome-report-date">Tanggal laporan</label><input type="date" id="indihome-report-date" name="report_date" value="{{ $reportDay->toDateString() }}" max="{{ $today->toDateString() }}" required></div>
            <button type="submit" class="button secondary">Terapkan</button>
            <a class="button secondary" href="{{ route($dashboardRoute, ['dashboard_service' => 'indihome']) }}">Hari Ini</a>
        </form>
        <div class="table-wrap" tabindex="0" role="region" aria-labelledby="indihome-checkpoint-title">
            <table class="indihome-checkpoint">
                <colgroup span="4"></colgroup>
                <colgroup span="4"></colgroup>
                <colgroup></colgroup>
                <thead>
                    <tr>
                        <th scope="col" rowspan="2" class="checkpoint-label">Region</th>
                        <th scope="col" rowspan="2" class="checkpoint-label">Branch</th>
                        <th scope="col" rowspan="2" class="checkpoint-label">Target 7K</th>
                        <th scope="col" rowspan="2" class="checkpoint-re">RE HI</th>
                        <th scope="colgroup" colspan="4" class="checkpoint-ps">PS HI</th>
                        <th scope="col" rowspan="2" class="checkpoint-ps">PS/RE HI</th>
                    </tr>
                    <tr>
                        <th scope="col" class="checkpoint-ps">ACOMP</th>
                        <th scope="col" class="checkpoint-ps">PS</th>
                        <th scope="col" class="checkpoint-ps">Est PS HI</th>
                        <th scope="col" class="checkpoint-ods">PS One Day Service</th>
                    </tr>
                </thead>
                @foreach($regions as $region => $group)
                    <tbody>
                        @foreach($group['branches'] as $branch => $row)
                            <tr>
                                @if($loop->first)
                                    <th scope="rowgroup" rowspan="{{ count($group['branches']) }}" class="checkpoint-region">GM {{ $region }}</th>
                                @endif
                                <th scope="row">{{ $branch }}</th>
                                @include('area.indihome-metrics', ['orderScope' => ['region' => $region, 'branch' => $branch], 'scopeLabel' => $branch])
                            </tr>
                        @endforeach
                    </tbody>
                    <tbody>
                        <tr class="checkpoint-total">
                            <th scope="row" colspan="2" class="checkpoint-label">Total Region {{ $region }}</th>
                            @include('area.indihome-metrics', ['row' => $group['total'], 'orderScope' => ['region' => $region], 'scopeLabel' => $region])
                        </tr>
                    </tbody>
                @endforeach
                <tfoot>
                    <tr class="checkpoint-total">
                        <th scope="row" colspan="2" class="checkpoint-label">Total Area 3 Jawa Bali</th>
                        @include('area.indihome-metrics', ['row' => $area, 'orderScope' => [], 'scopeLabel' => 'Area 3 Jawa Bali'])
                    </tr>
                </tfoot>
            </table>
        </div>
        <footer class="area-table-note small muted checkpoint-footer">
            @if(!$reportDay->isSameDay($today))
                <span class="checkpoint-historical">Tanggal lampau dihitung dari status terakhir yang masih tersedia di sumber.</span>
            @endif
            <span>Source: Kpro - Fullfilment End State</span>
            <span class="checkpoint-last-sync">Last Sync : @if($lastSync)<time datetime="{{ $lastSync->toIso8601String() }}">{{ $lastSync->format('d/m/Y H:i') }} WIB</time>@else Belum tersedia @endif</span>
        </footer>
    </section>
    @include('area.indihome-provisioning')
    @include('dashboard.order-dialog')
</div>
@endsection
