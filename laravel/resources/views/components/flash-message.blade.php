{{-- The one-line "it worked" / "it failed" strip that appears after a redirect.
     Kept in the layout so every screen gets it for free. --}}
@if (session('status'))
    <div role="status" class="mb-4 flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800">
        <x-icon name="check" class="mt-0.5 h-5 w-5 shrink-0" />
        <p>{{ session('status') }}</p>
    </div>
@endif

@if (session('error'))
    <div role="alert" class="mb-4 flex items-start gap-3 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800">
        <x-icon name="x-mark" class="mt-0.5 h-5 w-5 shrink-0" />
        <p>{{ session('error') }}</p>
    </div>
@endif
