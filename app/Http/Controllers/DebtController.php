<?php

namespace App\Http\Controllers;

use App\Enums\PaymentMethod;
use App\Http\Controllers\Concerns\FiltersByDate;
use App\Http\Requests\StoreDebtPaymentRequest;
use App\Models\Customer;
use App\Models\Debt;
use App\Models\DebtPayment;
use App\Models\Setting;
use App\Services\DebtService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The debts book: who owes what, when it is due, and the money coming back in.
 *
 * Three screens sit on top of one idea: a debt is only ever reduced by a real
 * payment. Nothing on this controller writes a debt off or edits a balance by
 * hand, so "what is owed" always adds up to the payments that have been taken.
 */
class DebtController extends Controller
{
    use FiltersByDate;

    /**
     * Rows per page in the debts list.
     */
    private const PER_PAGE = 15;

    /**
     * The aging buckets, in the order they are shown.
     *
     * @var array<int, string>
     */
    private const BUCKETS = ['current', 'days_31_60', 'days_61_90', 'over_90'];

    /**
     * The debts list, filtered and summarised.
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Debt::class);

        $filters = $this->filters($request);

        return view('debts.index', [
            'debts' => $this->filteredQuery($filters)
                ->with(['customer', 'sale'])
                ->orderBy('due_date')
                ->orderBy('id')
                ->paginate(self::PER_PAGE)
                ->withQueryString(),
            'filters' => $filters,
            'customers' => $this->customers(),
            'summary' => $this->summary(),
        ]);
    }

    /**
     * One debt, with its payments and the sale behind it.
     */
    public function show(Debt $debt): View
    {
        $this->authorize('view', $debt);

        $debt->load(['customer', 'sale', 'debtPayments.user']);

        return view('debts.show', [
            'debt' => $debt,
            // A debt is settled with cash or M-Pesa, never with more credit.
            'methods' => [PaymentMethod::Cash, PaymentMethod::Mpesa],
            'businessName' => $this->businessName(),
        ]);
    }

    /**
     * Take a payment against a debt.
     */
    public function storePayment(StoreDebtPaymentRequest $request, Debt $debt, DebtService $debts): RedirectResponse
    {
        $debts->recordPayment($debt, $request->validated(), $request->user());

        return redirect()
            ->route('debts.show', $debt)
            ->with('status', 'Payment of '.format_ksh($request->validated()['amount']).' recorded.');
    }

    /**
     * The debtors aging report: what is owed, bucketed by how old it is.
     */
    public function aging(): View
    {
        $this->authorize('viewAny', Debt::class);

        $aging = $this->agingReport();

        return view('debts.aging', [
            'rows' => $aging['rows'],
            'totals' => $aging['totals'],
            'grand' => $aging['grand'],
            'buckets' => $this->bucketLabels(),
        ]);
    }

    /**
     * Download the aging report as a spreadsheet-friendly CSV.
     */
    public function exportAging(): StreamedResponse
    {
        $this->authorize('viewAny', Debt::class);

        $aging = $this->agingReport();
        $labels = $this->bucketLabels();
        $filename = 'balsheet-debtors-aging-'.now()->format('Y-m-d-His').'.csv';

        return response()->streamDownload(function () use ($aging, $labels): void {
            $handle = fopen('php://output', 'w');

            if ($handle === false) {
                return;
            }

            // Money is written as a plain number so a spreadsheet can total it.
            $header = ['Customer', 'Phone'];
            foreach (self::BUCKETS as $bucket) {
                $header[] = $labels[$bucket];
            }
            $header[] = 'Total owed';

            $this->writeCsvRow($handle, $header);

            foreach ($aging['rows'] as $row) {
                $line = [$row['name'], $row['phone']];
                foreach (self::BUCKETS as $bucket) {
                    $line[] = number_format($row[$bucket], 2, '.', '');
                }
                $line[] = number_format($row['total'], 2, '.', '');

                $this->writeCsvRow($handle, $line);
            }

            $total = ['Total'];
            foreach (self::BUCKETS as $bucket) {
                $total[] = number_format($aging['totals'][$bucket], 2, '.', '');
            }
            $total[] = number_format($aging['grand'], 2, '.', '');

            $this->writeCsvRow($handle, $total);

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /*
    |--------------------------------------------------------------------------
    | Query building
    |--------------------------------------------------------------------------
    */

    /**
     * The debts query with the shopkeeper's filters applied.
     *
     * @param  array<string, string>  $filters
     * @return Builder<Debt>
     */
    private function filteredQuery(array $filters): Builder
    {
        return Debt::query()
            ->when(
                $filters['status'] === 'outstanding',
                fn (Builder $query): Builder => $query->unpaid()
            )
            ->when(
                in_array($filters['status'], ['unpaid', 'partial', 'paid'], true),
                fn (Builder $query): Builder => $query->where('status', $filters['status'])
            )
            ->when($filters['customer'] !== '', fn (Builder $query): Builder => $query->where('customer_id', $filters['customer']))
            ->when($filters['overdue'] === '1', fn (Builder $query): Builder => $query->overdue())
            ->when($filters['from'] !== '', fn (Builder $query): Builder => $query->whereDate('created_at', '>=', $filters['from']))
            ->when($filters['to'] !== '', fn (Builder $query): Builder => $query->whereDate('created_at', '<=', $filters['to']));
    }

    /**
     * The current filter values, tidied up for the filter bar and the links.
     *
     * @return array<string, string>
     */
    private function filters(Request $request): array
    {
        $status = (string) $request->input('status', 'outstanding');

        return [
            'status' => in_array($status, ['outstanding', 'unpaid', 'partial', 'paid', 'all'], true)
                ? $status
                : 'outstanding',
            'customer' => (string) $request->input('customer', ''),
            'overdue' => $request->boolean('overdue') ? '1' : '',
            'from' => $this->dateOrBlank($request->input('from')),
            'to' => $this->dateOrBlank($request->input('to')),
        ];
    }

    /**
     * The four numbers shown above the debts list.
     *
     * @return array{owed: float, overdue: float, debtors: int, collected: float}
     */
    private function summary(): array
    {
        return [
            'owed' => (float) Debt::query()->unpaid()->sum('balance'),
            'overdue' => (float) Debt::query()->overdue()->sum('balance'),
            'debtors' => Debt::query()->unpaid()->distinct()->count('customer_id'),
            'collected' => (float) DebtPayment::query()
                ->where('created_at', '>=', now()->startOfMonth())
                ->sum('amount'),
        ];
    }

    /**
     * Customers for the filter bar and the payment form.
     *
     * @return Collection<int, Customer>
     */
    private function customers(): Collection
    {
        return Customer::query()->orderBy('name')->get(['id', 'name', 'phone']);
    }

    /*
    |--------------------------------------------------------------------------
    | The aging report
    |--------------------------------------------------------------------------
    */

    /**
     * Work out the aging report: one row per customer who still owes money.
     *
     * Grouping happens in PHP rather than SQL. A small shop has a handful of
     * debtors, and doing it here keeps the same code working on SQLite in the
     * tests and MySQL in the shop.
     *
     * @return array{rows: Collection<int, array<string, mixed>>, totals: array<string, float>, grand: float}
     */
    private function agingReport(): array
    {
        $debts = Debt::query()->unpaid()->with('customer')->get();

        $rows = $debts
            ->groupBy('customer_id')
            ->map(function (Collection $group): array {
                $customer = $group->first()->customer;

                $row = [
                    'id' => $customer?->id,
                    'name' => $customer?->name ?? 'Deleted customer',
                    'phone' => $customer?->phone ?? '',
                    'total' => 0.0,
                ];

                foreach (self::BUCKETS as $bucket) {
                    $sum = (float) $group
                        ->filter(fn (Debt $debt): bool => $debt->agingBucket() === $bucket)
                        ->sum('balance');

                    $row[$bucket] = $sum;
                    $row['total'] += $sum;
                }

                return $row;
            })
            ->sortByDesc('total')
            ->values();

        $totals = [];
        $grand = 0.0;

        foreach (self::BUCKETS as $bucket) {
            $totals[$bucket] = (float) $rows->sum($bucket);
            $grand += $totals[$bucket];
        }

        return ['rows' => $rows, 'totals' => $totals, 'grand' => $grand];
    }

    /**
     * The words shown at the top of each aging column.
     *
     * @return array<string, string>
     */
    private function bucketLabels(): array
    {
        return [
            'current' => 'Current (0-30 days)',
            'days_31_60' => '31-60 days',
            'days_61_90' => '61-90 days',
            'over_90' => 'Over 90 days',
        ];
    }

    /**
     * The shop's name, used in the SMS reminder the debt screens offer.
     */
    private function businessName(): string
    {
        return (string) Setting::get('business_name', config('app.name', 'Balsheet'));
    }

    /**
     * Write one CSV line.
     *
     * The escape character is passed explicitly as an empty string: PHP 8.4
     * deprecates relying on the default, and leaving it out is what the CSV
     * standard expects anyway.
     *
     * @param  resource  $handle
     * @param  array<int, string|int|float>  $row
     */
    private function writeCsvRow($handle, array $row): void
    {
        fputcsv($handle, $row, ',', '"', '');
    }
}
