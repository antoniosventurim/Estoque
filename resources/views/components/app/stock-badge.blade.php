@props(['stock', 'minStock', 'maxStock' => 0])
@php
    $margin = (int) \App\Models\Setting::get('alerta_estoque_acima_minimo', 30);
    $warnThreshold = $minStock * (1 + $margin / 100);

    if ($stock == 0) {
        $cls = 'bg-mv-danger-light text-white';
        $label = 'Zerado';
    } elseif ($stock <= $minStock) {
        $cls = 'bg-mv-danger-light text-white';
        $label = 'Crítico';
    } elseif ($stock <= $warnThreshold) {
        $cls = 'bg-mv-warning-bg text-mv-warning';
        $label = 'Baixo';
    } elseif ($maxStock > 0 && $stock > $maxStock) {
        $cls = 'bg-purple-500/15 text-purple-400';
        $label = 'Excesso';
    } else {
        $cls = 'bg-mv-success-bg text-mv-success dark:text-white';
        $label = 'Normal';
    }
@endphp
<span class="inline-block rounded px-1.5 py-0.5 text-[13px] font-medium {{ $cls }}">{{ $label }}</span>