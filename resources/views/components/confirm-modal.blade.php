{{--
    The shared confirmation dialog.

    Anything with a data-confirm attribute - a form, a link or a submit button -
    is intercepted by resources/js/app.js, which opens this dialog instead of
    the browser's own confirm() popup. The dialog then runs the pending action.
--}}
<div
    x-data="{
        open: false,
        message: '',
        action: null,
        ask(event) {
            this.message = event.detail.message || 'Are you sure?';
            this.action = event.detail.onConfirm || null;
            this.open = true;
            this.$nextTick(() => { if (this.$refs.confirmButton) { this.$refs.confirmButton.focus(); } });
        },
        close() {
            this.open = false;
            this.action = null;
        },
        confirm() {
            const run = this.action;
            this.close();
            if (typeof run === 'function') { run(); }
        },
    }"
    x-on:balsheet-confirm.window="ask($event)"
    x-on:keydown.escape.window="open && close()"
    x-show="open"
    x-cloak
    class="fixed inset-0 z-[60] flex items-end justify-center px-4 py-6 sm:items-center"
    role="dialog"
    aria-modal="true"
    aria-labelledby="confirm-modal-title"
>
    <div
        x-show="open"
        x-transition:enter="transition-opacity ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition-opacity ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="fixed inset-0 bg-slate-900/60"
        x-on:click="close()"
    ></div>

    <div
        x-show="open"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
        x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
        x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
        class="relative w-full max-w-md overflow-hidden rounded-xl bg-white shadow-xl"
    >
        <div class="flex items-start gap-3 p-5">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-amber-50 text-amber-600">
                <x-icon name="exclamation-triangle" class="h-5 w-5" />
            </span>

            <div>
                <h2 id="confirm-modal-title" class="text-sm font-semibold text-slate-900">Please confirm</h2>
                <p class="mt-1 text-sm text-slate-600" x-text="message"></p>
            </div>
        </div>

        <div class="flex justify-end gap-2 border-t border-slate-200 bg-slate-50 px-5 py-3">
            <x-secondary-button type="button" x-on:click="close()">Cancel</x-secondary-button>
            <x-danger-button type="button" x-ref="confirmButton" x-on:click="confirm()">Yes, continue</x-danger-button>
        </div>
    </div>
</div>
