@props(['type'])

@php
    use App\Enums\StockMovementType;

    // Green for stock arriving, rose for stock leaving the shop, blue for a
    // sale and grey for a correction made by hand.
    $classes = match ($type) {
        StockMovementType::In => 'bg-emerald-100 text-emerald-800 ring-emerald-600/20',
        StockMovementType::Out => 'bg-rose-100 text-rose-800 ring-rose-600/20',
        StockMovementType::Sale => 'bg-sky-100 text-sky-800 ring-sky-600/20',
        StockMovementType::Adjustment => 'bg-amber-100 text-amber-800 ring-amber-600/20',
        StockMovementType::Return => 'bg-violet-100 text-violet-800 ring-violet-600/20',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium ring-1 ring-inset $classes"]) }}>
    {{ $type->label() }}
</span>
