<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>Receipt {{ $sale->invoice_number }} — {{ config('app.name', 'Balsheet') }}</title>

        <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css'])

        {{-- The receipt is meant for paper. The toolbar disappears, the page
             loses its grey background and the sheet fills the width. --}}
        <style>
            @media print {
                .no-print { display: none !important; }
                body { background: #ffffff; }
                .receipt { max-width: none; margin: 0; box-shadow: none; border: 0; }
                @page { margin: 12mm; }
            }
        </style>
    </head>

    <body class="min-h-screen bg-slate-100 font-sans text-slate-900 antialiased">
        {{-- On-screen controls, hidden when printing. --}}
        <div class="no-print mx-auto flex max-w-xl flex-wrap items-center justify-between gap-2 px-4 py-4">
            <a
                href="{{ route('sales.show', $sale) }}"
                class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50"
            >
                <x-icon name="arrow-uturn-left" class="h-4 w-4" />
                Back to sale
            </a>

            <div class="flex items-center gap-2">
                <a
                    href="{{ route('sales.create') }}"
                    class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50"
                >
                    <x-icon name="plus" class="h-4 w-4" />
                    New sale
                </a>

                <button
                    type="button"
                    onclick="window.print()"
                    class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white shadow-sm transition hover:bg-emerald-700"
                >
                    <x-icon name="printer" class="h-4 w-4" />
                    Print
                </button>
            </div>
        </div>

        {{-- The receipt itself --}}
        <main class="receipt mx-auto max-w-xl bg-white p-6 shadow-sm sm:rounded-xl sm:mb-8">
            <header class="border-b border-dashed border-slate-300 pb-4 text-center">
                @if (($business['show_logo'] ?? false) && $business['logo'])
                    <img
                        src="{{ $business['logo'] }}"
                        alt="{{ $business['name'] }}"
                        class="mx-auto mb-2 h-14 w-auto max-w-[12rem] object-contain"
                    >
                @endif

                <h1 class="text-lg font-bold tracking-tight text-slate-900">{{ $business['name'] }}</h1>

                @if ($business['address'])
                    <p class="mt-0.5 text-xs text-slate-500">{{ $business['address'] }}</p>
                @endif

                @if ($business['phone'])
                    <p class="text-xs text-slate-500">Tel: {{ $business['phone'] }}</p>
                @endif

                @if (! empty($business['email']))
                    <p class="text-xs text-slate-500">{{ $business['email'] }}</p>
                @endif

                <p class="mt-2 text-sm font-semibold uppercase tracking-widest text-slate-700">Sales receipt</p>
            </header>

            {{-- Invoice meta --}}
            <dl class="grid grid-cols-2 gap-x-4 gap-y-1 border-b border-dashed border-slate-300 py-4 text-xs">
                <div class="flex justify-between gap-2">
                    <dt class="text-slate-500">Invoice</dt>
                    <dd class="font-mono font-medium text-slate-900">{{ $sale->invoice_number }}</dd>
                </div>

                <div class="flex justify-between gap-2">
                    <dt class="text-slate-500">Date</dt>
                    <dd class="text-slate-900">{{ $sale->created_at->format('d/m/Y H:i') }}</dd>
                </div>

                <div class="flex justify-between gap-2">
                    <dt class="text-slate-500">Cashier</dt>
                    <dd class="text-slate-900">{{ $sale->user?->name ?? '—' }}</dd>
                </div>

                <div class="flex justify-between gap-2">
                    <dt class="text-slate-500">Customer</dt>
                    <dd class="text-right text-slate-900">{{ $sale->customer?->name ?? 'Walk-in' }}</dd>
                </div>
            </dl>

            {{-- Items --}}
            <table class="w-full border-b border-dashed border-slate-300 py-2 text-xs">
                <thead>
                    <tr class="text-left text-slate-500">
                        <th class="py-2">Item</th>
                        <th class="py-2 text-center">Qty</th>
                        <th class="py-2 text-right">Price</th>
                        <th class="py-2 text-right">Amount</th>
                    </tr>
                </thead>

                <tbody>
                    @foreach ($sale->saleItems as $item)
                        <tr class="align-top">
                            <td class="py-1 pr-2 text-slate-900">{{ $item->product_name }}</td>
                            <td class="py-1 text-center tabular-nums text-slate-600">{{ $item->quantity }}</td>
                            <td class="py-1 text-right tabular-nums text-slate-600">{{ number_format((float) $item->unit_price, 2) }}</td>
                            <td class="py-1 text-right tabular-nums text-slate-900">{{ number_format((float) $item->subtotal, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            {{-- Totals --}}
            <dl class="space-y-1 py-4 text-xs">
                <div class="flex justify-between">
                    <dt class="text-slate-500">Subtotal</dt>
                    <dd class="tabular-nums text-slate-900">{{ format_ksh($sale->subtotal) }}</dd>
                </div>

                @if ((float) $sale->discount > 0)
                    <div class="flex justify-between">
                        <dt class="text-slate-500">Discount</dt>
                        <dd class="tabular-nums text-slate-900">-{{ format_ksh($sale->discount) }}</dd>
                    </div>
                @endif

                @if ((float) $sale->vat_amount > 0)
                    <div class="flex justify-between">
                        <dt class="text-slate-500">VAT</dt>
                        <dd class="tabular-nums text-slate-900">{{ format_ksh($sale->vat_amount) }}</dd>
                    </div>
                @endif

                <div class="flex justify-between border-t border-slate-300 pt-1 text-sm font-bold">
                    <dt class="text-slate-900">Total</dt>
                    <dd class="tabular-nums text-slate-900">{{ format_ksh($sale->total) }}</dd>
                </div>

                <div class="flex justify-between pt-1">
                    <dt class="text-slate-500">Paid by {{ $sale->payment_method->label() }}</dt>
                    <dd class="tabular-nums text-slate-900">{{ format_ksh($sale->amount_paid) }}</dd>
                </div>

                <div class="flex justify-between">
                    <dt class="text-slate-500">Change</dt>
                    <dd class="tabular-nums text-slate-900">{{ format_ksh($sale->change_given) }}</dd>
                </div>
            </dl>

            @if ($sale->payment_method === App\Enums\PaymentMethod::Credit)
                <p class="rounded-lg bg-amber-50 px-3 py-2 text-center text-xs text-amber-800">
                    This sale was put on credit. The balance is owed to {{ $business['name'] }}.
                </p>
            @endif

            @if ($business['footer'])
                <footer class="mt-4 border-t border-dashed border-slate-300 pt-4 text-center text-xs text-slate-500">
                    {{ $business['footer'] }}
                </footer>
            @endif
        </main>
    </body>
</html>
