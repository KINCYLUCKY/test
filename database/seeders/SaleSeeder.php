<?php

namespace Database\Seeders;

use App\Enums\DebtStatus;
use App\Enums\PaymentMethod;
use App\Enums\SaleStatus;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Two months of trading history, so the reports have something to report on.
 *
 * The seeder writes sales, their lines and the odd credit debt across the last
 * two months. It is deliberately the only place that fabricates sales: nothing
 * here touches stock levels, so the seeded catalogue stays exactly as the
 * product seeder left it. Real trading is recorded through the till, which
 * moves stock properly.
 *
 * The random number generator is seeded with a fixed value, so the demo data
 * (and any test that asserts on it) is the same every time. The whole seeder
 * does nothing if sales already exist, so it never piles up duplicates.
 */
class SaleSeeder extends Seeder
{
    /**
     * How many days back the trade goes.
     */
    private const DAYS = 60;

    /**
     * The fixed seed for the random generator, so the demo is reproducible.
     */
    private const RANDOM_SEED = 20261015;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (Sale::query()->exists()) {
            return;
        }

        $products = Product::query()->get(['id', 'name', 'buying_price', 'selling_price']);
        $customers = Customer::query()->get(['id', 'name']);
        $users = User::query()->get(['id']);

        if ($products->isEmpty() || $users->isEmpty()) {
            return;
        }

        mt_srand(self::RANDOM_SEED);

        // Invoice numbers restart each day, so the sequence is tracked by date.
        $sequence = [];

        for ($daysAgo = self::DAYS; $daysAgo >= 0; $daysAgo--) {
            $date = today()->subDays($daysAgo);

            for ($sale = 0, $today = mt_rand(0, 4); $sale < $today; $sale++) {
                $this->createSale($date, $products, $customers, $users, $sequence);
            }
        }
    }

    /**
     * Create one sale, its lines, and a debt when it was put on credit.
     *
     * @param  Collection<int, Product>  $products
     * @param  Collection<int, Customer>  $customers
     * @param  Collection<int, User>  $users
     * @param  array<string, int>  $sequence
     */
    private function createSale(Carbon $date, Collection $products, Collection $customers, Collection $users, array &$sequence): void
    {
        $method = $this->pickMethod();
        $customer = $this->pickCustomer($customers, $method);

        // One to three distinct products on the line.
        $chosen = [];

        for ($attempt = 0, $wanted = mt_rand(1, 3); count($chosen) < $wanted && $attempt < 10; $attempt++) {
            $product = $products[mt_rand(0, $products->count() - 1)];
            $chosen[$product->id] = $product;
        }

        $subtotal = 0.0;
        $lines = [];

        foreach ($chosen as $product) {
            $quantity = mt_rand(1, 3);
            $subtotal += (float) $product->selling_price * $quantity;

            $lines[] = [
                'product_id' => $product->id,
                'product_name' => $product->name,
                'quantity' => $quantity,
                'unit_price' => $product->selling_price,
                'buying_price' => $product->buying_price,
                'subtotal' => (float) $product->selling_price * $quantity,
            ];
        }

        // A small discount now and then, never more than the sale is worth.
        $discount = mt_rand(0, 9) === 0 ? min((float) mt_rand(50, 300), $subtotal) : 0.0;
        $taxable = $subtotal - $discount;

        $rate = (float) Setting::get('vat_rate', '16') / 100;
        $vat = Setting::bool('vat_registered', true) && mt_rand(0, 9) > 1
            ? round($taxable * $rate, 2)
            : 0.0;

        $total = round($taxable + $vat, 2);

        $when = $date->copy()->setTime(mt_rand(8, 20), mt_rand(0, 59));

        $key = $date->format('Ymd');
        $sequence[$key] = ($sequence[$key] ?? 0) + 1;

        $sale = new Sale([
            'invoice_number' => 'INV-'.$key.'-'.str_pad((string) $sequence[$key], 4, '0', STR_PAD_LEFT),
            'customer_id' => $customer?->id,
            'user_id' => $users[mt_rand(0, $users->count() - 1)]->id,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'vat_amount' => $vat,
            'total' => $total,
            'payment_method' => $method,
            // Credit is settled later, so nothing changes hands at the till.
            'amount_paid' => $method === PaymentMethod::Credit ? 0 : $total,
            'change_given' => 0,
            'status' => SaleStatus::Completed,
        ]);

        $sale->created_at = $when;
        $sale->updated_at = $when;
        $sale->save();

        foreach ($lines as $line) {
            $sale->saleItems()->create($line);
        }

        if ($method === PaymentMethod::Credit && $customer !== null) {
            $debt = $sale->debt()->create([
                'customer_id' => $customer->id,
                'original_amount' => $total,
                'amount_paid' => 0,
                'balance' => $total,
                'due_date' => $when->copy()->addDays(30)->toDateString(),
                'status' => DebtStatus::Unpaid,
            ]);

            $debt->forceFill(['created_at' => $when, 'updated_at' => $when])->save();

            $customer->increment('credit_balance', $total);
        }
    }

    /**
     * Pick a payment method: mostly cash, plenty of M-Pesa, the odd credit sale.
     */
    private function pickMethod(): PaymentMethod
    {
        $roll = mt_rand(1, 100);

        return match (true) {
            $roll <= 50 => PaymentMethod::Cash,
            $roll <= 85 => PaymentMethod::Mpesa,
            default => PaymentMethod::Credit,
        };
    }

    /**
     * Pick the customer, if any. A credit sale always needs one; a cash or
     * M-Pesa sale is a walk-in about half the time.
     *
     * @param  Collection<int, Customer>  $customers
     */
    private function pickCustomer(Collection $customers, PaymentMethod $method): ?Customer
    {
        if ($customers->isEmpty()) {
            return null;
        }

        if ($method !== PaymentMethod::Credit && mt_rand(0, 1) === 0) {
            return null;
        }

        return $customers[mt_rand(0, $customers->count() - 1)];
    }
}
