@props(['column', 'label', 'sort', 'direction'])

@php
    // Clicking a new column sorts it ascending; clicking the column that is
    // already sorted flips the direction.
    $active = $sort === $column;
    $next = $active && $direction === 'asc' ? 'desc' : 'asc';

    // fullUrlWithQuery keeps every other filter, and passing page as null drops
    // it, so sorting never lands the user on a page that no longer exists.
    $url = request()->fullUrlWithQuery([
        'sort' => $column,
        'direction' => $next,
        'page' => null,
    ]);
@endphp

<th scope="col" {{ $attributes->merge(['class' => 'px-4 py-3 text-xs font-semibold uppercase tracking-wide text-slate-500']) }}>
    <a href="{{ $url }}" class="inline-flex items-center gap-1 transition hover:text-slate-900">
        {{ $label }}

        @if ($active)
            <x-icon :name="$direction === 'asc' ? 'chevron-up' : 'chevron-down'" class="h-3.5 w-3.5 text-emerald-600" />
        @else
            {{-- A faint double chevron hints that this column can be sorted. --}}
            <x-icon name="chevron-up-down" class="h-3.5 w-3.5 text-slate-300" />
        @endif
    </a>
</th>
