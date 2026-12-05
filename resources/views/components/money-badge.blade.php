@props(['amount'])

@php
    // Red whenever money is owed, so an unpaid balance catches the eye on the
    // customer list. A zero balance stays quiet.
    $owes = (float) $amount > 0;

    $classes = $owes
        ? 'bg-rose-100 text-rose-800 ring-rose-600/20'
        : 'bg-slate-100 text-slate-500 ring-slate-500/20';
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center whitespace-nowrap rounded-full px-2 py-0.5 text-xs font-medium tabular-nums ring-1 ring-inset $classes"]) }}>
    {{ format_ksh($amount) }}
</span>
