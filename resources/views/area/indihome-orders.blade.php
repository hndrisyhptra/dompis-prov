@extends(request()->routeIs('public.*') ? 'layouts.public-monitoring' : 'layouts.app')
@section('title', 'Daftar Work Order IndiHome')
@section('content')
<div class="page-heading">
    <h1>{{ $title }}</h1>
    <a class="button secondary" href="{{ route(request()->routeIs('public.*') ? 'public.dashboard' : 'area.dashboard', ['dashboard_service' => 'indihome', 'report_date' => $day]) }}">Kembali ke dashboard</a>
</div>
<section class="panel">@include('area.indihome-orders-table')</section>
@endsection
