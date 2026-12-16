@php($selection = $order->getKey().':'.$order->revision)
<input type="checkbox" name="orders[]" value="{{ $selection }}" form="priority-progress-form" data-select-issue
    aria-label="Pilih WO {{ $order->no_tq_sc_id }}" @checked(in_array($selection, (array) old('orders'), true))>
