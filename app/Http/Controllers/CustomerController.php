<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCustomerRequest;
use App\Http\Requests\UpdateCustomerRequest;
use App\Models\Customer;
use App\Models\Setting;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * The customer book.
 *
 * Staff add and edit customers here; an administrator may archive one. The
 * page a customer opens onto is the whole story of that customer: what they
 * have bought, what they still owe and how much they have spent in total.
 */
class CustomerController extends Controller
{
    /**
     * Rows per page in the customer list.
     */
    private const PER_PAGE = 15;

    /**
     * How many recent purchases and debts the customer page shows.
     */
    private const HISTORY_LIMIT = 10;

    /**
     * The customer list, searchable by name, phone or email.
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Customer::class);

        $search = trim((string) $request->input('search', ''));

        return view('customers.index', [
            'customers' => Customer::query()
                ->search($search)
                ->orderBy('name')
                ->paginate(self::PER_PAGE)
                ->withQueryString(),
            'search' => $search,
            'summary' => $this->summary(),
        ]);
    }

    /**
     * The "add a customer" form.
     */
    public function create(): View
    {
        $this->authorize('create', Customer::class);

        return view('customers.create', ['customer' => new Customer]);
    }

    /**
     * Save a new customer.
     */
    public function store(StoreCustomerRequest $request): RedirectResponse
    {
        $customer = Customer::create($request->validated());

        return redirect()
            ->route('customers.show', $customer)
            ->with('status', $customer->name.' was added to the customer book.');
    }

    /**
     * One customer, with their purchase and debt history.
     */
    public function show(Customer $customer): View
    {
        $this->authorize('view', $customer);

        return view('customers.show', [
            'customer' => $customer,
            'sales' => $customer->sales()
                ->withCount('saleItems')
                ->latest()
                ->limit(self::HISTORY_LIMIT)
                ->get(),
            'debts' => $customer->debts()
                ->with('sale')
                ->latest()
                ->limit(self::HISTORY_LIMIT)
                ->get(),
            'totalSpent' => $customer->totalSpent(),
            'outstanding' => $customer->outstanding(),
            'businessName' => (string) Setting::get('business_name', config('app.name', 'Balsheet')),
        ]);
    }

    /**
     * The "edit a customer" form.
     */
    public function edit(Customer $customer): View
    {
        $this->authorize('update', $customer);

        return view('customers.edit', ['customer' => $customer]);
    }

    /**
     * Save changes to a customer.
     */
    public function update(UpdateCustomerRequest $request, Customer $customer): RedirectResponse
    {
        $customer->update($request->validated());

        return redirect()
            ->route('customers.show', $customer)
            ->with('status', $customer->name.' was updated.');
    }

    /**
     * Archive a customer. Administrators only.
     *
     * A customer who still owes money cannot be archived: the debt would be
     * left pointing at someone the shop can no longer find. Settle the debt
     * first, then archive.
     */
    public function destroy(Customer $customer): RedirectResponse
    {
        $this->authorize('delete', $customer);

        if ($customer->owesMoney()) {
            return back()->with(
                'error',
                $customer->name.' still owes '.format_ksh($customer->credit_balance).'. Settle the debt before archiving them.'
            );
        }

        // Soft delete: their sales and settled debts keep pointing at a real
        // customer, so old receipts and reports never change.
        $customer->delete();

        return redirect()
            ->route('customers.index')
            ->with('status', $customer->name.' was archived.');
    }

    /*
    |--------------------------------------------------------------------------
    | Query building
    |--------------------------------------------------------------------------
    */

    /**
     * The three numbers shown above the customer list.
     *
     * @return array{customers: int, owing: int, owed: float}
     */
    private function summary(): array
    {
        return [
            'customers' => Customer::query()->count(),
            'owing' => Customer::query()->where('credit_balance', '>', 0)->count(),
            'owed' => (float) Customer::query()->sum('credit_balance'),
        ];
    }
}
