@extends('layouts.app')

@section('public-navigation')
<div class="mobile-bar">
    <button class="button secondary" id="menu-toggle" aria-controls="sidebar" aria-expanded="false">Menu</button>
    <div><strong>Wibsy</strong><div class="small muted">Area Jawa Bali</div></div>
</div>
<button class="drawer-backdrop" aria-label="Tutup menu" hidden></button>
<aside class="sidebar" id="sidebar">
    <a class="brand" href="{{ route('public.dashboard') }}">
        <span class="brand-mark" aria-hidden="true">W</span>
        <span>Wibsy<small>Area Jawa Bali</small></span>
    </a>
    <div class="nav-label">Operasional</div>
    <nav aria-label="Menu monitoring publik">
        @foreach(['public.dashboard' => ['Dashboard Area', 'dashboard'], 'public.priorities' => ['Monitoring Prioritas', 'bookmark'], 'public.orders' => ['Work Orders', 'orders']] as $route => [$label, $icon])
            <a class="nav-link {{ request()->routeIs($route) ? 'active' : '' }}" href="{{ route($route) }}" @if(request()->routeIs($route)) aria-current="page" @endif><x-icon :name="$icon"/> {{ $label }}</a>
        @endforeach
    </nav>
</aside>
@endsection

@section('public-topbar')
<div class="topbar">
    <span>Operasional Area <span class="muted">/ @yield('title', 'Monitoring')</span></span>
    <div class="topbar-actions">
        <span class="small muted topbar-date">{{ now()->timezone('Asia/Jakarta')->translatedFormat('d M Y') }} · WIB</span>
        <button type="button" class="button secondary icon-button" data-theme-toggle aria-label="Aktifkan mode gelap" title="Aktifkan mode gelap"><span class="theme-moon"><x-icon name="moon"/></span><span class="theme-sun"><x-icon name="sun"/></span></button>
        @auth
            <a class="button secondary" href="{{ route('public.dashboard') }}">Ruang kerja</a>
        @else
            <a class="button primary" href="{{ route('login') }}">Login</a>
        @endauth
    </div>
</div>
@endsection
