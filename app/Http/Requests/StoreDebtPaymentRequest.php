<?php

namespace App\Http\Requests;

use App\Enums\PaymentMethod;
use App\Models\Debt;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Validation for recording a payment against a debt.
 *
 * The shape of the payment is checked here - it is a positive amount, coming in
 * by cash or M-Pesa - and the one rule that needs the debt itself (the payment
 * may not be more than the balance) is checked in after().
 */
class StoreDebtPaymentRequest extends FormRequest
{
    /**
     * Anyone who works the till may take a payment.
     */
    public function authorize(): bool
    {
        $debt = $this->route('debt');

        return $debt instanceof Debt && $this->user()->can('recordPayment', $debt);
    }

    /**
     * The rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'amount' => ['required', 'numeric', 'min:0.01', 'max:99999999'],
            // A debt is settled with real money, so credit is not offered.
            'payment_method' => [
                'required',
                Rule::in([PaymentMethod::Cash->value, PaymentMethod::Mpesa->value]),
            ],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * A payment may not be more than what is still owed.
     *
     * The service checks this again inside the transaction; this copy exists so
     * the shopkeeper gets the error next to the box they typed in.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $debt = $this->route('debt');

                if (! $debt instanceof Debt || $validator->errors()->has('amount')) {
                    return;
                }

                if (round((float) $this->input('amount'), 2) > (float) $debt->balance) {
                    $validator->errors()->add(
                        'amount',
                        'That is more than the '.format_ksh($debt->balance).' still owed.'
                    );
                }
            },
        ];
    }
}
