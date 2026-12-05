@props(['variant' => 'primary'])

@php
    // Anchors styled exactly like x-primary-button / x-secondary-button /
    // x-danger-button, so a "Cancel" link and a "Save" button line up.
    $base = 'inline-flex items-center justify-center gap-2 rounded-lg px-4 py-2 text-xs font-semibold uppercase tracking-widest transition duration-150 ease-in-out focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2';

    $variants = [
        'primary' => 'bg-emerald-600 text-white hover:bg-emerald-700 focus:bg-emerald-700 active:bg-emerald-800',
        'secondary' => 'border border-slate-300 bg-white text-slate-700 shadow-sm hover:bg-slate-50',
        'danger' => 'bg-rose-600 text-white hover:bg-rose-700 focus:bg-rose-700 active:bg-rose-800',
    ];
@endphp

<a {{ $attributes->merge(['class' => $base.' '.($variants[$variant] ?? $variants['primary'])]) }}>
    {{ $slot }}
</a>
