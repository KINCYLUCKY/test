<?php

namespace App\Http\Requests;

use App\Enums\PaymentMethod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The till's payload.
 *
 * This checks the shape of what was posted - there is a sale, every line names
 * a real product, the money is a number. The rules that need to look at the
 * products themselves (is there enough stock, is the cash enough to cover the
 * total, does a credit sale name a customer) live in SaleService, so the
 * arithmetic is only ever worked out in one place.
 */
class StoreSaleRequest extends FormRequest
{
    /**
     * Any signed-in member of staff can ring up a sale.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Normalise the handful of fields that may arrive as "on"/"" or be absent.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'apply_vat' => $this->boolean('apply_vat'),
            'discount_type' => $this->input('discount_type') ?: 'none',
            'customer_id' => $this->filled('customer_id') ? $this->input('customer_id') : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            // A walk-in customer is the default, so this stays optional.
            'customer_id' => [
                'nullable',
                'integer',
                Rule::exists('customers', 'id')->whereNull('deleted_at'),
            ],

            'payment_method' => ['required', Rule::enum(PaymentMethod::class)],

            // Only a VAT-registered shop applies this, and the cashier can turn
            // it off for a sale that should not carry VAT.
            'apply_vat' => ['boolean'],

            'discount_type' => ['required', Rule::in(['none', 'fixed', 'percent'])],
            'discount_value' => ['nullable', 'numeric', 'min:0'],

            'amount_paid' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:500'],

            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => [
                'required',
                'integer',
                Rule::exists('products', 'id')->whereNull('deleted_at'),
            ],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:100000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'items.required' => 'Add at least one product to the sale.',
            'items.min' => 'Add at least one product to the sale.',
            'items.*.product_id.required' => 'A line on the sale is missing its product.',
            'items.*.quantity.min' => 'Every product needs a quantity of at least one.',
        ];
    }
}
