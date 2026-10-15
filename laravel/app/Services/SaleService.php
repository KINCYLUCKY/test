<?php

namespace App\Services;

use App\Enums\DebtStatus;
use App\Enums\PaymentMethod;
use App\Enums\SaleStatus;
use App\Enums\StockMovementType;
use App\Models\Customer;
use App\Models\Debt;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Turns a filled-in till screen into a saved sale.
 *
 * Everything a sale touches - the sale, its line items, the stock it used and
 * the debt a credit sale raises - is written inside one transaction, so a sale
 * can never half-happen. The stock itself is still moved by StockService, which
 * keeps the "no stock changes without a movement" promise intact.
 */
class SaleService
{
    /**
     * How long a credit customer is given to settle, in days.
     *
     * Used to set the debt's due date. The aging report measures from the day
     * the debt was raised, not from this date.
     */
    private const CREDIT_DAYS = 30;

    public function __construct(private readonly StockService $stock) {}

    /**
     * Record a completed sale.
     *
     * $data is the validated payload from the till: the items to sell, how the
     * customer is paying, an optional discount and - for a credit sale - the
     * customer. Prices come from the products in the database, never from the
     * posted form, so a tampered page cannot sell below the shelf price.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException when the sale cannot be completed
     */
    public function create(array $data, User $cashier): Sale
    {
        return DB::transaction(function () use ($data, $cashier): Sale {
            // Two lines for the same product are merged so the stock movement
            // and the line items agree.
            $lines = $this->mergeLines($data['items']);

            // Lock the products for the length of the transaction, then read
            // the current prices and names off them.
            $products = Product::query()
                ->whereIn('id', array_keys($lines))
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            [$items, $subtotal] = $this->lineItems($lines, $products);

            $discount = $this->discount($data, $subtotal);
            $vat = $this->vat($data, $subtotal - $discount);
            $total = round($subtotal - $discount + $vat, 2);

            $method = PaymentMethod::from($data['payment_method']);
            $customerId = $data['customer_id'] ?? null;

            if ($method === PaymentMethod::Credit && $customerId === null) {
                throw ValidationException::withMessages([
                    'customer_id' => 'Choose a customer before putting a sale on credit.',
                ]);
            }

            [$amountPaid, $change] = $this->payment($method, $data, $total);

            $sale = Sale::query()->create([
                'invoice_number' => Sale::nextInvoiceNumber(),
                'customer_id' => $customerId,
                'user_id' => $cashier->id,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'vat_amount' => $vat,
                'total' => $total,
                'payment_method' => $method,
                'amount_paid' => $amountPaid,
                'change_given' => $change,
                'status' => SaleStatus::Completed,
                'notes' => $data['notes'] ?? null,
            ]);

            $sale->saleItems()->createMany($items);

            // Take the stock off the shelf through the ledger. If any line is
            // short, StockService throws and the whole sale rolls back.
            foreach ($lines as $productId => $quantity) {
                $this->stock->move(
                    $products->get($productId),
                    StockMovementType::Sale,
                    $quantity,
                    'Sold on '.$sale->invoice_number,
                    $cashier->id,
                    $sale->invoice_number,
                );
            }

            if ($method === PaymentMethod::Credit) {
                $this->raiseDebt($sale);
            }

            return $sale;
        });
    }

    /**
     * Cancel a completed sale, returning its stock and undoing its debt.
     *
     * A deposit already taken against a credit sale blocks the cancellation:
     * the shop would otherwise erase money it has collected. An administrator
     * looks after that case by hand.
     *
     * @throws ValidationException
     */
    public function cancel(Sale $sale, User $user): void
    {
        DB::transaction(function () use ($sale, $user): void {
            $sale = Sale::query()->whereKey($sale->getKey())->lockForUpdate()->firstOrFail();

            if ($sale->isCancelled()) {
                throw ValidationException::withMessages([
                    'sale' => 'That sale was already cancelled.',
                ]);
            }

            $debt = $sale->debt;

            if ($debt && (float) $debt->amount_paid > 0) {
                throw ValidationException::withMessages([
                    'sale' => 'This credit sale already has payments against it. Settle it before cancelling.',
                ]);
            }

            $this->restoreStock($sale, $user);

            if ($debt) {
                // The debt goes away with the sale and the customer's running
                // balance drops by whatever was still owed.
                Customer::withTrashed()
                    ->whereKey($sale->customer_id)
                    ->decrement('credit_balance', $debt->balance);

                $debt->delete();
            }

            $sale->update(['status' => SaleStatus::Cancelled]);
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Internals
    |--------------------------------------------------------------------------
    */

    /**
     * Group identical products so one product means one line and one movement.
     *
     * @param  array<int, array<string, mixed>>  $rows
     * @return array<int, int> product id => quantity
     */
    private function mergeLines(array $rows): array
    {
        $lines = [];

        foreach ($rows as $row) {
            $productId = (int) $row['product_id'];
            $quantity = (int) $row['quantity'];
            $lines[$productId] = ($lines[$productId] ?? 0) + $quantity;
        }

        return $lines;
    }

    /**
     * Build the sale_items rows and add up the subtotal.
     *
     * @param  array<int, int>  $lines
     * @param  Collection<int, Product>  $products
     * @return array{0: array<int, array<string, mixed>>, 1: float}
     */
    private function lineItems(array $lines, $products): array
    {
        $items = [];
        $subtotal = 0.0;

        foreach ($lines as $productId => $quantity) {
            $product = $products->get($productId);

            if ($product === null) {
                throw ValidationException::withMessages([
                    'items' => 'A product on this sale is no longer in the catalogue.',
                ]);
            }

            $lineTotal = round((float) $product->selling_price * $quantity, 2);
            $subtotal += $lineTotal;

            $items[] = [
                'product_id' => $product->id,
                // Snapshots: the receipt keeps showing today's name and cost
                // even after the product is renamed or repriced.
                'product_name' => $product->name,
                'quantity' => $quantity,
                'unit_price' => $product->selling_price,
                'buying_price' => $product->buying_price,
                'subtotal' => $lineTotal,
            ];
        }

        return [$items, round($subtotal, 2)];
    }

    /**
     * Turn the discount the cashier chose into an amount in shillings.
     *
     * A fixed discount is capped at the subtotal so a sale can never go
     * negative by mistake.
     *
     * @param  array<string, mixed>  $data
     */
    private function discount(array $data, float $subtotal): float
    {
        $value = max((float) ($data['discount_value'] ?? 0), 0);

        return match ($data['discount_type'] ?? 'none') {
            'percent' => round($subtotal * min($value, 100) / 100, 2),
            'fixed' => round(min($value, $subtotal), 2),
            default => 0.0,
        };
    }

    /**
     * The VAT on a sale, if the shop is registered and the cashier applied it.
     *
     * @param  array<string, mixed>  $data
     */
    private function vat(array $data, float $taxable): float
    {
        if (empty($data['apply_vat']) || ! Setting::bool('vat_registered', true)) {
            return 0.0;
        }

        $rate = (float) Setting::get('vat_rate', '16');

        return round(max($taxable, 0) * $rate / 100, 2);
    }

    /**
     * Work out how much was handed over and how much change to give.
     *
     * Cash can be overpaid (change comes back), M-Pesa and credit settle to the
     * cent.
     *
     * @param  array<string, mixed>  $data
     * @return array{0: float, 1: float} amount paid, change given
     */
    private function payment(PaymentMethod $method, array $data, float $total): array
    {
        if ($method !== PaymentMethod::Cash) {
            // M-Pesa is paid in full; a credit sale is paid nothing now.
            return [$method === PaymentMethod::Mpesa ? $total : 0.0, 0.0];
        }

        $paid = round((float) ($data['amount_paid'] ?? 0), 2);

        if ($paid < $total) {
            throw ValidationException::withMessages([
                'amount_paid' => 'The amount paid is less than the total due.',
            ]);
        }

        return [$paid, round($paid - $total, 2)];
    }

    /**
     * Raise the debt a credit sale leaves behind and add it to the customer's
     * running balance.
     */
    private function raiseDebt(Sale $sale): void
    {
        Debt::query()->create([
            'customer_id' => $sale->customer_id,
            'sale_id' => $sale->id,
            'original_amount' => $sale->total,
            'amount_paid' => 0,
            'balance' => $sale->total,
            'due_date' => now()->addDays(self::CREDIT_DAYS)->startOfDay(),
            'status' => DebtStatus::Unpaid,
        ]);

        $sale->customer?->increment('credit_balance', $sale->total);
    }

    /**
     * Put a cancelled sale's items back on the shelf, through the ledger.
     */
    private function restoreStock(Sale $sale, User $user): void
    {
        $items = $sale->saleItems;

        // A product may have been archiving since the sale. Restoring stock to
        // something no longer in the catalogue makes no sense, so it is skipped.
        $products = Product::query()
            ->whereIn('id', $items->pluck('product_id')->all())
            ->get()
            ->keyBy('id');

        foreach ($items as $item) {
            $product = $products->get($item->product_id);

            if ($product === null) {
                continue;
            }

            $this->stock->move(
                $product,
                StockMovementType::Return,
                $item->quantity,
                'Sale '.$sale->invoice_number.' cancelled',
                $user->id,
                $sale->invoice_number,
            );
        }
    }
}
