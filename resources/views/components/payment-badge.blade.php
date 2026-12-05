@props(['method'])

@php
    // One colour per payment method so the till type is readable at a glance:
    // green for cash, blue for M-Pesa and amber for anything left on credit.
    $classes = match ($method) {
        App\Enums\PaymentMethod::Cash => 'bg-emerald-100 text-emerald-800 ring-emerald-600/20',
        App\Enums\PaymentMethod::Mpesa => 'bg-sky-100 text-sky-800 ring-sky-600/20',
        App\Enums\PaymentMethod::Credit => 'bg-amber-100 text-amber-800 ring-amber-600/20',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium ring-1 ring-inset $classes"]) }}>
    {{ $method->label() }}
</span>
