@props(['status'])

@php
    use App\Enums\SaleStatus;

    // Green once the sale is rung up, amber while it is pending and rose once
    // it has been cancelled; a cancelled sale no longer counts towards takings.
    $classes = match ($status) {
        SaleStatus::Completed => 'bg-emerald-100 text-emerald-800 ring-emerald-600/20',
        SaleStatus::Pending => 'bg-amber-100 text-amber-800 ring-amber-600/20',
        SaleStatus::Cancelled => 'bg-rose-100 text-rose-800 ring-rose-600/20',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium ring-1 ring-inset $classes"]) }}>
    {{ $status->label() }}
</span>
