<nav class="area-dashboard-tabs" aria-label="Layanan Work Order">
    <a class="area-dashboard-tab {{ !$indihome ? 'active' : '' }}" href="{{ route('work-orders.index') }}" @if(!$indihome) aria-current="page" @endif>WIBS</a>
    <a class="area-dashboard-tab {{ $indihome ? 'active' : '' }}" href="{{ route('indihome.orders.index') }}" @if($indihome) aria-current="page" @endif>IndiHome</a>
</nav>
