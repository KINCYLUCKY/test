@props(['product'])

@php
    // Red when the shelf is empty, amber when the reorder level has been
    // reached, green when there is stock to spare.
    $classes = match (true) {
        $product->is_out_of_stock => 'bg-rose-100 text-rose-800 ring-rose-600/20',
        $product->is_low_stock => 'bg-amber-100 text-amber-800 ring-amber-600/20',
        default => 'bg-emerald-100 text-emerald-800 ring-emerald-600/20',
    };

    $label = match (true) {
        $product->is_out_of_stock => 'Out of stock',
        $product->is_low_stock => 'Low stock',
        default => 'In stock',
    };
@endphp

{{-- The number alone is enough most of the time, so the words are only spelled
     out when something is wrong and the colour alone might be missed. --}}
<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1 whitespace-nowrap rounded-full px-2 py-0.5 text-xs font-medium ring-1 ring-inset $classes"]) }}>
    <span title="{{ $label }}">
        {{ $product->stock_quantity }}<span class="sr-only">, {{ $label }}</span>
    </span>

    @if ($product->is_out_of_stock)
        <span aria-hidden="true">Out</span>
    @elseif ($product->is_low_stock)
        <span aria-hidden="true">Low</span>
    @endif
</span>
