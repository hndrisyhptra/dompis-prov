@php($dashboardRoute = request()->routeIs('public.*') ? 'public.dashboard' : 'area.dashboard')
<nav class="area-dashboard-tabs" aria-label="Layanan Dashboard Area">
    <a @class(['area-dashboard-tab', 'active' => $activeService === 'wibs'])
        href="{{ route($dashboardRoute) }}" @if($activeService === 'wibs') aria-current="page" @endif>WIBS</a>
    <a @class(['area-dashboard-tab', 'active' => $activeService === 'indihome'])
        href="{{ route($dashboardRoute, ['dashboard_service' => 'indihome']) }}" @if($activeService === 'indihome') aria-current="page" @endif>INDIHOME</a>
</nav>
