<?php

namespace App\Http\Controllers;

use App\Enums\PaymentMethod;
use App\Enums\SaleStatus;
use App\Http\Controllers\Concerns\FiltersByDate;
use App\Http\Requests\StoreSaleRequest;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Setting;
use App\Models\User;
use App\Services\SaleService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * The till and the sales history.
 *
 * The controller keeps every shape of a sale - the money, the stock and any
 * debt - inside SaleService, so a screen full of buttons stays thin and the
 * arithmetic is never repeated.
 */
class SaleController extends Controller
{
    use FiltersByDate;

    /**
     * Sales shown per page in the history.
     */
    private const PER_PAGE = 15;

    /**
     * The sales history, filtered by the shopkeeper.
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Sale::class);

        $filters = $this->filters($request);

        return view('sales.index', [
            'sales' => $this->filteredQuery($filters)
                ->with(['customer', 'user'])
                ->withCount('saleItems')
                ->latest()
                ->paginate(self::PER_PAGE)
                ->withQueryString(),
            'filters' => $filters,
            'customers' => $this->customers(),
            'cashiers' => $this->cashiers(),
            'summary' => $this->summary($filters),
        ]);
    }

    /**
     * The point of sale: products on the left, the cart on the right.
     *
     * The product grid and the customer list are sent to the page in one go and
     * searched in the browser, so adding an item never waits for the network.
     */
    public function create(): View
    {
        $this->authorize('create', Sale::class);

        return view('sales.create', [
            'config' => [
                'products' => $this->register(),
                'customers' => $this->customers()
                    ->map(fn (Customer $customer): array => [
                        'id' => $customer->id,
                        'name' => $customer->name,
                        'phone' => $customer->phone,
                    ])
                    ->all(),
                'categories' => Category::query()
                    ->orderBy('name')
                    ->get(['id', 'name'])
                    ->map(fn (Category $category): array => [
                        'id' => $category->id,
                        'name' => $category->name,
                    ])
                    ->all(),
                'vatRegistered' => Setting::bool('vat_registered', true),
                'vatRate' => (float) Setting::get('vat_rate', '16'),
            ],
        ]);
    }

    /**
     * Complete a sale and send the cashier to its receipt.
     */
    public function store(StoreSaleRequest $request, SaleService $sales): RedirectResponse
    {
        $sale = $sales->create($request->validated(), $request->user());

        return redirect()
            ->route('sales.receipt', $sale)
            ->with('status', 'Sale '.$sale->invoice_number.' completed.');
    }

    /**
     * A single sale, with its lines and any debt it raised.
     */
    public function show(Sale $sale): View
    {
        $this->authorize('view', $sale);

        $sale->load(['saleItems', 'customer', 'user', 'debt']);

        return view('sales.show', ['sale' => $sale]);
    }

    /**
     * The printable receipt.
     */
    public function receipt(Sale $sale): View
    {
        $this->authorize('view', $sale);

        $sale->load(['saleItems', 'customer', 'user']);

        return view('sales.receipt', [
            'sale' => $sale,
            'business' => $this->business(),
        ]);
    }

    /**
     * Cancel a sale: put the stock back and wipe out any debt it raised.
     *
     * Only an administrator reaches here.
     */
    public function cancel(Sale $sale, SaleService $sales): RedirectResponse
    {
        $this->authorize('cancel', $sale);

        try {
            $sales->cancel($sale, request()->user());
        } catch (ValidationException $exception) {
            $message = collect($exception->errors())->flatten()->first();

            return back()->with('error', $message);
        }

        return back()->with('status', 'Sale '.$sale->invoice_number.' was cancelled and its stock returned.');
    }

    /*
    |--------------------------------------------------------------------------
    | Query building
    |--------------------------------------------------------------------------
    */

    /**
     * The sales query with the shopkeeper's filters applied.
     *
     * @param  array<string, string>  $filters
     * @return Builder<Sale>
     */
    private function filteredQuery(array $filters): Builder
    {
        return Sale::query()
            ->when($filters['payment'] !== '', fn (Builder $query): Builder => $query->where('payment_method', $filters['payment']))
            ->when($filters['status'] !== '', fn (Builder $query): Builder => $query->where('status', $filters['status']))
            ->when($filters['customer'] !== '', fn (Builder $query): Builder => $query->where('customer_id', $filters['customer']))
            ->when($filters['cashier'] !== '', fn (Builder $query): Builder => $query->where('user_id', $filters['cashier']))
            ->when($filters['from'] !== '', fn (Builder $query): Builder => $query->where('created_at', '>=', Carbon::parse($filters['from'])->startOfDay()))
            ->when($filters['to'] !== '', fn (Builder $query): Builder => $query->where('created_at', '<=', Carbon::parse($filters['to'])->endOfDay()));
    }

    /**
     * The current filter values, tidied up for the filter bar and the links.
     *
     * @return array<string, string>
     */
    private function filters(Request $request): array
    {
        $payment = (string) $request->input('payment', '');
        $status = (string) $request->input('status', '');

        return [
            'payment' => in_array($payment, $this->paymentValues(), true) ? $payment : '',
            'status' => in_array($status, $this->statusValues(), true) ? $status : '',
            'customer' => (string) $request->input('customer', ''),
            'cashier' => (string) $request->input('cashier', ''),
            'from' => $this->dateOrBlank($request->input('from')),
            'to' => $this->dateOrBlank($request->input('to')),
        ];
    }

    /**
     * Today's takings, this month's takings and the total the filters matched.
     *
     * Cancelled sales never count, so the corner shop's numbers stay honest.
     *
     * @param  array<string, string>  $filters
     * @return array{today: float, month: float, filtered: float}
     */
    private function summary(array $filters): array
    {
        return [
            'today' => (float) Sale::query()
                ->notCancelled()
                ->where('created_at', '>=', today()->startOfDay())
                ->sum('total'),
            'month' => (float) Sale::query()
                ->notCancelled()
                ->where('created_at', '>=', now()->startOfMonth())
                ->sum('total'),
            'filtered' => (float) $this->filteredQuery($filters)
                ->where('status', '!=', SaleStatus::Cancelled)
                ->sum('total'),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Data for the screens
    |--------------------------------------------------------------------------
    */

    /**
     * The product register the till sells from.
     *
     * Only active products with their selling price and stock are sent, mapped
     * into the plain arrays the browser works with.
     *
     * @return array<int, array<string, mixed>>
     */
    private function register(): array
    {
        return Product::query()
            ->active()
            ->orderBy('name')
            ->get(['id', 'name', 'sku', 'barcode', 'selling_price', 'stock_quantity', 'reorder_level', 'category_id'])
            ->map(fn (Product $product): array => [
                'id' => $product->id,
                'name' => $product->name,
                'sku' => $product->sku,
                'barcode' => $product->barcode,
                'price' => (float) $product->selling_price,
                'price_label' => format_ksh($product->selling_price),
                'stock' => (int) $product->stock_quantity,
                'reorder_level' => (int) $product->reorder_level,
                'category_id' => $product->category_id,
                'out' => $product->is_out_of_stock,
                'low' => $product->is_low_stock,
            ])
            ->all();
    }

    /**
     * Customers for the till's picker and the history filter.
     *
     * @return Collection<int, Customer>
     */
    private function customers(): Collection
    {
        return Customer::query()->orderBy('name')->get(['id', 'name', 'phone']);
    }

    /**
     * Staff for the "served by" filter.
     *
     * @return Collection<int, User>
     */
    private function cashiers(): Collection
    {
        return User::query()->orderBy('name')->get(['id', 'name']);
    }

    /**
     * The business details printed on a receipt, straight from settings.
     *
     * @return array<string, string|bool|null>
     */
    private function business(): array
    {
        $logo = (string) Setting::get('business_logo', '');

        return [
            'name' => (string) Setting::get('business_name', config('app.name', 'Balsheet')),
            'address' => (string) Setting::get('business_address', ''),
            'phone' => (string) Setting::get('business_phone', ''),
            'email' => (string) Setting::get('business_email', ''),
            'footer' => (string) Setting::get('receipt_footer', ''),
            'logo' => $logo !== '' ? Storage::disk('public')->url($logo) : null,
            'show_logo' => Setting::bool('receipt_show_logo', true),
        ];
    }

    /**
     * Every payment method as a string, for the filter dropdown.
     *
     * @return array<int, string>
     */
    private function paymentValues(): array
    {
        return array_map(fn (PaymentMethod $method): string => $method->value, PaymentMethod::cases());
    }

    /**
     * Every sale status as a string, for the filter dropdown.
     *
     * @return array<int, string>
     */
    private function statusValues(): array
    {
        return array_map(fn (SaleStatus $status): string => $status->value, SaleStatus::cases());
    }
}
