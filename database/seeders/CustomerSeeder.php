<?php

namespace Database\Seeders;

use App\Enums\DebtStatus;
use App\Models\Customer;
use Illuminate\Database\Seeder;

/**
 * A handful of customers so the debts screens have something real to show.
 *
 * firstOrCreate and a check for an existing debt keep the seeder safe to run
 * again and again.
 */
class CustomerSeeder extends Seeder
{
    /**
     * The people on the books. Phones are Kenyan mobile numbers.
     *
     * @var array<int, array<string, string>>
     */
    private const CUSTOMERS = [
        ['name' => 'Wanjiku Kamau', 'phone' => '0712 345 678', 'email' => 'wanjiku.kamau@example.com', 'address' => 'Kibera, Nairobi'],
        ['name' => 'Otieno Odhiambo', 'phone' => '0723 456 789', 'email' => 'otieno.odhiambo@example.com', 'address' => 'Kisumu CBD'],
        ['name' => 'Amina Hassan', 'phone' => '0734 567 890', 'email' => null, 'address' => 'Mombasa Old Town'],
        ['name' => 'Peter Mwangi', 'phone' => '0745 678 901', 'email' => 'peter.mwangi@example.com', 'address' => 'Nakuru Town'],
        ['name' => 'Grace Njeri', 'phone' => '0756 789 012', 'email' => null, 'address' => 'Thika'],
        ['name' => 'David Kipchoge', 'phone' => '0767 890 123', 'email' => 'david.kip@example.com', 'address' => 'Eldoret'],
        ['name' => 'Faith Achieng', 'phone' => '0778 901 234', 'email' => null, 'address' => 'Kisii'],
        ['name' => 'Mohamed Ali', 'phone' => '0789 012 345', 'email' => 'mohamed.ali@example.com', 'address' => 'Malindi'],
    ];

    /**
     * A few customers who owe money, spread across the aging buckets.
     *
     * "days" is how long ago the debt was raised, so the report has something
     * to sort into each column.
     *
     * @var array<int, array{phone: string, amount: float, days: int}>
     */
    private const CREDITORS = [
        ['phone' => '0712 345 678', 'amount' => 2500, 'days' => 5],
        ['phone' => '0723 456 789', 'amount' => 4800, 'days' => 40],
        ['phone' => '0734 567 890', 'amount' => 7300, 'days' => 75],
        ['phone' => '0745 678 901', 'amount' => 12000, 'days' => 120],
    ];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach (self::CUSTOMERS as $row) {
            Customer::query()->firstOrCreate(
                ['phone' => $row['phone']],
                $row,
            );
        }

        foreach (self::CREDITORS as $credit) {
            $customer = Customer::query()->where('phone', $credit['phone'])->first();

            if ($customer === null || $customer->debts()->exists()) {
                continue;
            }

            $raisedOn = now()->subDays($credit['days']);

            $debt = $customer->debts()->create([
                'original_amount' => $credit['amount'],
                'amount_paid' => 0,
                'balance' => $credit['amount'],
                'due_date' => $raisedOn->copy()->addDays(30)->toDateString(),
                'status' => DebtStatus::Unpaid,
            ]);

            // Backdate the debt so the aging report has real ages to show.
            $debt->forceFill(['created_at' => $raisedOn, 'updated_at' => $raisedOn])->save();

            $customer->update(['credit_balance' => $credit['amount']]);
        }
    }
}
