@props(['route', 'icon', 'active' => false])

@php
    // Active links use a solid emerald pill so the current page is obvious
    // even on a bright phone screen in a shop.
    $linkClasses = $active
        ? 'bg-emerald-600 text-white shadow-sm'
        : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900';

    $iconClasses = $active
        ? 'text-white'
        : 'text-slate-400 group-hover:text-slate-600';
@endphp

<a
    href="{{ route($route) }}"
    @if ($active) aria-current="page" @endif
    {{ $attributes->merge(['class' => "group flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition $linkClasses"]) }}
>
    <x-icon :name="$icon" class="h-5 w-5 shrink-0 {{ $iconClasses }}" />
    <span class="truncate">{{ $slot }}</span>
</a>
