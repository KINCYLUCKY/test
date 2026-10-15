<?php

namespace App\Http\Requests;

use App\Models\Customer;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

/**
 * Validation for adding a customer.
 *
 * UpdateCustomerRequest extends this class, so the two forms never drift apart.
 *
 * The credit balance is deliberately absent: what a customer owes is worked out
 * from their debts, never typed in by hand.
 */
class StoreCustomerRequest extends FormRequest
{
    /**
     * Anyone signed in may add a customer, often mid-sale.
     */
    public function authorize(): bool
    {
        return $this->user()->can('create', Customer::class);
    }

    /**
     * The rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:20', $this->uniquePhoneRule()],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * Friendly wording, since the shopkeeper reads these messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'phone.required' => 'A phone number is needed to identify the customer.',
            'phone.unique' => 'Another customer already uses that phone number.',
        ];
    }

    /**
     * A "unique" rule for the phone number that ignores the customer being
     * edited. On create there is nothing to ignore.
     */
    protected function uniquePhoneRule(): Unique
    {
        $rule = Rule::unique(Customer::class, 'phone');

        if ($customer = $this->ignoreCustomer()) {
            $rule->ignore($customer);
        }

        return $rule;
    }

    /**
     * The customer whose own phone should be ignored by the unique rule.
     */
    protected function ignoreCustomer(): ?Customer
    {
        return null;
    }
}
