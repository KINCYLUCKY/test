<?php

namespace App\Http\Requests;

use App\Models\Supplier;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validation for adding a supplier.
 *
 * UpdateSupplierRequest extends this class, so the two forms never drift apart.
 */
class StoreSupplierRequest extends FormRequest
{
    /**
     * Only an administrator may add a supplier.
     */
    public function authorize(): bool
    {
        return $this->user()->can('create', Supplier::class);
    }

    /**
     * The rules that apply to the request.
     *
     * Phone is required because it is how most wholesalers in the market are
     * actually reached; everything else is optional.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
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
            'name.required' => 'A supplier needs a name.',
            'phone.required' => 'A phone number is needed to reach the supplier.',
            'email.email' => 'That does not look like a valid email address.',
        ];
    }
}
