@props(['movement'])

@php
    use App\Models\StockMovement;

    /** @var StockMovement $movement */
    $signed = $movement->signedQuantity();

    // Green for stock arriving, rose for stock leaving, grey for a change of
    // zero. The sign is printed so the column reads like a ledger at a glance.
    $colour = match (true) {
        $signed > 0 => 'text-emerald-700',
        $signed < 0 => 'text-rose-600',
        default => 'text-slate-500',
    };
@endphp

<span {{ $attributes->merge(['class' => "tabular-nums font-medium $colour"]) }}>
    {{ $signed > 0 ? '+' : '' }}{{ $signed }}
</span>
