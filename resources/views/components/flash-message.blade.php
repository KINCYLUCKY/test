{{--
    Flash messages, shown as toasts in the top-right corner.

    They sit in the layout, so every screen gets them for free, and they fade
    away on their own after a few seconds. A screen reader still announces
    them, because the roles are unchanged.
--}}
@if (session('status') || session('error'))
    <div class="fixed right-4 top-4 z-50 flex w-[calc(100%-2rem)] max-w-sm flex-col gap-2 print:hidden">
        @if (session('status'))
            <div
                x-data="{ show: true }"
                x-init="setTimeout(() => show = false, 6000)"
                x-show="show"
                x-cloak
                x-transition:enter="transition ease-out duration-300"
                x-transition:enter-start="opacity-0 translate-x-4"
                x-transition:enter-end="opacity-100 translate-x-0"
                x-transition:leave="transition ease-in duration-200"
                x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0"
                role="status"
                class="pointer-events-auto flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800 shadow-lg"
            >
                <x-icon name="check" class="mt-0.5 h-5 w-5 shrink-0" />
                <p class="flex-1">{{ session('status') }}</p>
                <button
                    type="button"
                    x-on:click="show = false"
                    class="-mr-1 -mt-1 rounded-lg p-1 text-emerald-600 transition hover:bg-emerald-100"
                >
                    <span class="sr-only">Dismiss</span>
                    <x-icon name="x-mark" class="h-4 w-4" />
                </button>
            </div>
        @endif

        @if (session('error'))
            <div
                x-data="{ show: true }"
                x-init="setTimeout(() => show = false, 8000)"
                x-show="show"
                x-cloak
                x-transition:enter="transition ease-out duration-300"
                x-transition:enter-start="opacity-0 translate-x-4"
                x-transition:enter-end="opacity-100 translate-x-0"
                x-transition:leave="transition ease-in duration-200"
                x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0"
                role="alert"
                class="pointer-events-auto flex items-start gap-3 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800 shadow-lg"
            >
                <x-icon name="x-mark" class="mt-0.5 h-5 w-5 shrink-0" />
                <p class="flex-1">{{ session('error') }}</p>
                <button
                    type="button"
                    x-on:click="show = false"
                    class="-mr-1 -mt-1 rounded-lg p-1 text-rose-600 transition hover:bg-rose-100"
                >
                    <span class="sr-only">Dismiss</span>
                    <x-icon name="x-mark" class="h-4 w-4" />
                </button>
            </div>
        @endif
    </div>
@endif
