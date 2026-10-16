@props(['title' => 'Balsheet screen', 'icon' => 'photo'])

{{-- Stands in for a screenshot in the user manual. It is drawn with HTML so it
     always matches the real theme and never goes stale as a binary file. --}}
<figure {{ $attributes->merge(['class' => 'overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm']) }}>
    <div class="flex items-center gap-1.5 border-b border-slate-200 bg-slate-50 px-3 py-2">
        <span class="h-2.5 w-2.5 rounded-full bg-rose-400"></span>
        <span class="h-2.5 w-2.5 rounded-full bg-amber-400"></span>
        <span class="h-2.5 w-2.5 rounded-full bg-emerald-400"></span>
        <span class="ml-2 truncate text-xs text-slate-500">{{ $title }} — Balsheet</span>
    </div>

    <div class="flex flex-col items-center justify-center gap-3 bg-gradient-to-br from-slate-50 to-emerald-50/50 px-6 py-10 text-center">
        <span class="flex h-12 w-12 items-center justify-center rounded-full bg-white text-emerald-600 shadow-sm">
            <x-icon :name="$icon" class="h-6 w-6" />
        </span>

        <figcaption class="text-sm font-medium text-slate-700">
            {{ $slot->isEmpty() ? $title : $slot }}
        </figcaption>
    </div>
</figure>
