<?php

namespace App\Http\Requests;

use App\Models\Supplier;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Validation for editing a supplier.
 *
 * Inherits every rule from StoreSupplierRequest; only the authorisation
 * differs, because editing needs the supplier being edited.
 */
class UpdateSupplierRequest extends StoreSupplierRequest
{
    /**
     * Only an administrator may edit a supplier.
     */
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->supplier());
    }

    /**
     * The fields to validate. Kept identical to adding a supplier on purpose.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return parent::rules();
    }

    /**
     * The supplier being edited, taken from the route.
     */
    protected function supplier(): Supplier
    {
        return $this->route('supplier');
    }
}
