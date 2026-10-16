@props(['icon' => 'cube', 'title' => 'Nothing here yet', 'description' => null])

{{-- The friendly "there is nothing to show" panel used inside empty tables and
     lists, so a blank screen never leaves the shopkeeper wondering. --}}
<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center gap-2 px-6 py-10 text-center']) }}>
    <span class="flex h-14 w-14 items-center justify-center rounded-full bg-slate-100 text-slate-400">
        <x-icon :name="$icon" class="h-7 w-7" />
    </span>

    <p class="text-sm font-semibold text-slate-700">{{ $title }}</p>

    @if ($description)
        <p class="max-w-sm text-xs text-slate-500">{{ $description }}</p>
    @endif

    @isset($actions)
        <div class="mt-2 flex flex-wrap items-center justify-center gap-2">{{ $actions }}</div>
    @endisset
</div>
