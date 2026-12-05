@props(['role'])

@php
    // Administrators get the emerald "trusted" colour; staff stay neutral.
    $classes = $role === App\Enums\UserRole::Admin
        ? 'bg-emerald-100 text-emerald-800 ring-emerald-600/20'
        : 'bg-slate-100 text-slate-600 ring-slate-500/20';
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium ring-1 ring-inset $classes"]) }}>
    {{ $role->label() }}
</span>
