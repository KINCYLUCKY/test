<?php

namespace App\Http\Requests;

use App\Models\Customer;

/**
 * Validation for editing a customer.
 *
 * Inherits every rule from StoreCustomerRequest and only changes one thing:
 * the phone number already on file for this customer stops counting as a
 * duplicate of itself.
 */
class UpdateCustomerRequest extends StoreCustomerRequest
{
    /**
     * Anyone signed in may edit a customer.
     */
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('customer'));
    }

    /**
     * Ignore this customer's own phone number when checking uniqueness.
     */
    protected function ignoreCustomer(): ?Customer
    {
        $customer = $this->route('customer');

        return $customer instanceof Customer ? $customer : null;
    }
}
