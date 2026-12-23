@if($installed && $formatted !== '—')
    @php
        $metrics = \App\Services\IndihomeAreaDashboard::ORDER_METRICS + \App\Services\IndihomeAreaDashboard::PROVISIONING_ORDER_METRICS;
        $label = $metrics[$metric].' · '.$scopeLabel;
        $ordersRoute = request()->routeIs('public.*') ? 'public.indihome-orders' : 'area.indihome-orders';
    @endphp
    <a class="checkpoint-order-link" href="{{ route($ordersRoute, $orderScope + ['metric' => $metric, 'report_date' => $reportDay->toDateString()]) }}"
        data-dashboard-orders data-modal-title="{{ $label }}" aria-haspopup="dialog"
        aria-controls="dashboard-order-dialog" aria-label="{{ $label }} · {{ $formatted }}">{{ $formatted }}</a>
@else
    {{ $formatted }}
@endif
