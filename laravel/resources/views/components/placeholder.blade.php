@props(['title' => 'Coming soon', 'description' => null, 'icon' => 'cube'])

{{-- Shown on screens that are scaffolded but not built yet, so the sidebar
     navigation can be reviewed without dead links. --}}
<div class="rounded-xl border-2 border-dashed border-slate-300 bg-white/70 px-6 py-12 text-center">
    <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-emerald-50 text-emerald-600">
        <x-icon :name="$icon" class="h-6 w-6" />
    </span>

    <h2 class="mt-4 text-base font-semibold text-slate-900">{{ $title }}</h2>

    @if ($description)
        <p class="mx-auto mt-1 max-w-md text-sm text-slate-500">{{ $description }}</p>
    @endif

    {{ $slot }}
</div>
