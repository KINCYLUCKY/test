<?php

namespace App\Http\Requests;

use App\Models\Product;
use Illuminate\Validation\Validator;

/**
 * Validation for editing a product.
 *
 * Inherits every rule from StoreProductRequest and then makes two changes:
 * the stock quantity is no longer editable (stock only moves through stock
 * movements), and a non-administrator may not alter the prices.
 */
class UpdateProductRequest extends StoreProductRequest
{
    /**
     * Anyone signed in may edit a product; the price rule is applied below.
     */
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('product'));
    }

    /**
     * Clearing the code on an edit keeps the one the product already has,
     * rather than quietly renaming the product behind the shopkeeper's back.
     */
    protected function prepareForValidation(): void
    {
        if (blank($this->input('sku'))) {
            $this->merge(['sku' => $this->route('product')->sku]);
        }
    }

    /**
     * The rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = parent::rules();

        // Stock is set once, when the product is created. From then on it is
        // the stock module's job, so the field is simply not accepted here.
        unset($rules['stock_quantity']);

        return $rules;
    }

    /**
     * Extra checks that need to look at the saved product, not just the form.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $product = $this->route('product');

                // Administrators may reprice whatever they like.
                if ($this->user()->isAdmin() || ! $product instanceof Product) {
                    return;
                }

                foreach (['buying_price', 'selling_price'] as $column) {
                    // A box the form did not send is simply unchanged.
                    if (! $this->has($column)) {
                        continue;
                    }

                    if (round((float) $this->input($column), 2) !== round((float) $product->{$column}, 2)) {
                        $validator->errors()->add(
                            $column,
                            'Only an administrator can change a product price.'
                        );
                    }
                }
            },
        ];
    }

    /**
     * Ignore this product's own code and barcode when checking uniqueness.
     */
    protected function ignoreProduct(): ?Product
    {
        $product = $this->route('product');

        return $product instanceof Product ? $product : null;
    }
}
