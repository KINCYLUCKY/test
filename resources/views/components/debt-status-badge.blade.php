@props(['status'])

@php
    use App\Enums\DebtStatus;

    // Money that has not come back yet is rose; a partly settled debt is amber;
    // a cleared one turns green.
    $classes = match ($status) {
        DebtStatus::Unpaid => 'bg-rose-100 text-rose-800 ring-rose-600/20',
        DebtStatus::Partial => 'bg-amber-100 text-amber-800 ring-amber-600/20',
        DebtStatus::Paid => 'bg-emerald-100 text-emerald-800 ring-emerald-600/20',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium ring-1 ring-inset $classes"]) }}>
    {{ $status->label() }}
</span>
