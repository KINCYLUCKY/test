@php
    // "Products" -> "products", used in the friendly empty-state sentence.
    $bulkNoun = strtolower($bulkType->label());
@endphp

{{-- Bulk delete ----------------------------------------------------------- --}}
{{-- Lets an administrator clear out several products, customers or suppliers
     at once. The shop's normal rules still apply: a customer who owes money
     or a supplier still attached to products has its checkbox disabled, and
     the controller skips it again on the way in. --}}
<div x-show="tab === 'bulk'" x-cloak>
    <x-card title="Bulk delete" description="Tidy up several records at once. Tick what you want gone, then delete it in one go.">
        <div class="space-y-5">
            <div class="flex items-start gap-3 rounded-lg bg-amber-50 px-4 py-3 ring-1 ring-amber-200">
                <x-icon name="exclamation-triangle" class="mt-0.5 h-4 w-4 shrink-0 text-amber-600" />

                <p class="text-xs text-amber-800">
                    Products and customers are only moved to the trash or archived, so old receipts still make sense. Sales, stock movements and debts cannot be deleted here - they are the shop's history.
                </p>
            </div>

            {{-- Choosing a type reloads the page with the matching list. --}}
            <form method="GET" action="{{ route('settings.index') }}" class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <input type="hidden" name="tab" value="bulk">

                <div>
                    <x-input-label for="bulk" value="What do you want to delete?" />

                    <x-select-input id="bulk" name="bulk" class="mt-1 block w-full" onchange="this.form.submit()">
                        @foreach ($bulkTypes as $type)
                            <option value="{{ $type->value }}" @selected($bulkType === $type)>{{ $type->label() }}</option>
                        @endforeach
                    </x-select-input>
                </div>

                <div class="sm:col-span-2">
                    <x-input-label for="bulk_search" value="Search" />

                    <div class="mt-1 flex gap-2">
                        <x-text-input
                            id="bulk_search"
                            name="bulk_search"
                            type="search"
                            class="block w-full"
                            :value="$bulkSearch"
                            placeholder="Name, code or phone number"
                        />

                        <x-primary-button type="submit">
                            <x-icon name="funnel" class="h-4 w-4" />
                            Filter
                        </x-primary-button>
                    </div>
                </div>
            </form>

            @if ($bulkRecords->isEmpty())
                <x-empty-state
                    icon="trash"
                    title="Nothing to delete"
                    :description="'No '.$bulkNoun.' match this search. Try clearing the filter.'"
                />
            @else
                {{-- One Alpine scope wraps the toolbar and the rows so "selected"
                     is shared between them. The delete form sits outside the
                     table and claims the row checkboxes with form="...", so a
                     disabled row can never be submitted. --}}
                <div x-data="{ selected: [] }">
                    <form id="bulk-delete-form" method="POST" action="{{ route('settings.bulk-delete') }}">
                        @csrf
                        @method('DELETE')
                        <input type="hidden" name="bulk" value="{{ $bulkType->value }}">
                    </form>

                    <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
                        <span class="text-xs text-slate-500" x-text="selected.length + ' selected'"></span>

                        <x-danger-button
                            type="submit"
                            form="bulk-delete-form"
                            data-confirm="Delete the selected records? This cannot be undone."
                            x-bind:disabled="selected.length === 0"
                        >
                            <x-icon name="trash" class="h-4 w-4" />
                            Delete selected
                        </x-danger-button>
                    </div>

                    <x-input-error :messages="$errors->get('ids')" class="mb-3" />

                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[36rem] text-left">
                            <thead class="bg-slate-50">
                                <tr>
                                    <th scope="col" class="w-10 px-4 py-3">
                                        <input
                                            type="checkbox"
                                            class="h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500"
                                            aria-label="Select every record on this page"
                                            x-on:change="
                                                const boxes = Array.from($el.closest('table').querySelectorAll('.js-bulk-row:not(:disabled)'));
                                                boxes.forEach(box => { box.checked = $event.target.checked; });
                                                selected = $event.target.checked ? boxes.map(box => box.value) : [];
                                            "
                                        >
                                    </th>

                                    <th scope="col" class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-slate-500">Name</th>
                                    <th scope="col" class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-slate-500">Details</th>
                                </tr>
                            </thead>

                            <tbody>
                                @foreach ($bulkRecords as $record)
                                    <tr class="border-t border-slate-100 align-middle hover:bg-slate-50">
                                        <td class="px-4 py-3">
                                            <input
                                                type="checkbox"
                                                class="js-bulk-row h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500 disabled:opacity-40"
                                                form="bulk-delete-form"
                                                name="ids[]"
                                                value="{{ $record['id'] }}"
                                                aria-label="Select {{ $record['title'] }}"
                                                x-model="selected"
                                                @disabled($record['blocked'])
                                            >
                                        </td>

                                        <td class="px-4 py-3">
                                            <p class="font-medium text-slate-900">{{ $record['title'] }}</p>
                                            <p class="mt-0.5 text-xs text-slate-400">{{ $record['subtitle'] }}</p>
                                        </td>

                                        <td class="px-4 py-3 text-sm">
                                            <p class="text-slate-600">{{ $record['meta'] }}</p>

                                            @if ($record['blocked'])
                                                <p class="mt-0.5 flex items-center gap-1 text-xs font-medium text-rose-600">
                                                    <x-icon name="exclamation-triangle" class="h-3.5 w-3.5" />
                                                    {{ $record['reason'] }}
                                                </p>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    {{-- The tab and type are carried in the links so paging never
                         drops the shopkeeper back onto the first card. --}}
                    <div class="mt-4">
                        {{ $bulkRecords->appends(['tab' => 'bulk', 'bulk' => $bulkType->value, 'bulk_search' => $bulkSearch])->links() }}
                    </div>
                </div>
            @endif
        </div>
    </x-card>
</div>
