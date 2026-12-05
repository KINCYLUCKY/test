<x-app-layout title="Debtors aging report">
    <x-page-header
        title="Debtors aging report"
        description="What each customer still owes, grouped by how long the debt has been outstanding."
    >
        <x-slot name="actions">
            <x-link-button variant="secondary" :href="route('debts.index')">
                <x-icon name="arrow-uturn-left" class="h-4 w-4" />
                All debts
            </x-link-button>

            <x-link-button :href="route('debts.aging.export')">
                <x-icon name="arrow-down-tray" class="h-4 w-4" />
                Export CSV
            </x-link-button>
        </x-slot>
    </x-page-header>

    <x-card class="mb-6">
        <p class="text-sm text-slate-600">
            Each debt is bucketed by its age, counted from the day it was raised. The older the bucket,
            the longer the shop has been waiting to be paid.
        </p>
    </x-card>

    <x-card title="Outstanding by customer">
        @if ($rows->isEmpty())
            <p class="text-sm text-slate-500">Nothing is owed to the shop right now. There is no aging to report.</p>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead>
                        <tr class="text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <th class="px-3 py-2">Customer</th>
                            <th class="px-3 py-2 text-right">{{ $buckets['current'] }}</th>
                            <th class="px-3 py-2 text-right">{{ $buckets['days_31_60'] }}</th>
                            <th class="px-3 py-2 text-right">{{ $buckets['days_61_90'] }}</th>
                            <th class="px-3 py-2 text-right">{{ $buckets['over_90'] }}</th>
                            <th class="px-3 py-2 text-right">Total owed</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-100">
                        @foreach ($rows as $row)
                            <tr class="hover:bg-slate-50">
                                <td class="px-3 py-2">
                                    @if ($row['id'])
                                        <a href="{{ route('customers.show', $row['id']) }}" class="font-medium text-slate-900 hover:text-emerald-700">
                                            {{ $row['name'] }}
                                        </a>
                                    @else
                                        <span class="text-slate-500">{{ $row['name'] }}</span>
                                    @endif
                                    @if ($row['phone'])
                                        <p class="text-xs text-slate-500">{{ $row['phone'] }}</p>
                                    @endif
                                </td>

                                @foreach (['current', 'days_31_60', 'days_61_90', 'over_90'] as $bucket)
                                    <td class="whitespace-nowrap px-3 py-2 text-right tabular-nums {{ $row[$bucket] > 0 ? 'text-slate-700' : 'text-slate-300' }}">
                                        {{ $row[$bucket] > 0 ? format_ksh($row[$bucket]) : '—' }}
                                    </td>
                                @endforeach

                                <td class="whitespace-nowrap px-3 py-2 text-right font-semibold tabular-nums text-slate-900">
                                    {{ format_ksh($row['total']) }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>

                    <tfoot>
                        <tr class="border-t-2 border-slate-300 font-semibold text-slate-900">
                            <td class="px-3 py-2">Total</td>
                            @foreach (['current', 'days_31_60', 'days_61_90', 'over_90'] as $bucket)
                                <td class="whitespace-nowrap px-3 py-2 text-right tabular-nums">
                                    {{ format_ksh($totals[$bucket]) }}
                                </td>
                            @endforeach
                            <td class="whitespace-nowrap px-3 py-2 text-right tabular-nums text-rose-700">
                                {{ format_ksh($grand) }}
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        @endif
    </x-card>
</x-app-layout>
