<?php

namespace App\Http\Requests;

use App\Models\Product;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

/**
 * Validation for adding a product.
 *
 * UpdateProductRequest extends this class, so the two forms never drift apart.
 */
class StoreProductRequest extends FormRequest
{
    /**
     * Anyone signed in may add a product to the catalogue.
     */
    public function authorize(): bool
    {
        return $this->user()->can('create', Product::class);
    }

    /**
     * Fill in an SKU when the box was left empty.
     *
     * This runs before validation, so the generated code still has to pass the
     * "unique" rule below.
     */
    protected function prepareForValidation(): void
    {
        if (blank($this->input('sku'))) {
            $this->merge(['sku' => Product::nextSku()]);
        }
    }

    /**
     * The rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'sku' => ['nullable', 'string', 'max:50', $this->uniqueRule('sku')],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],

            // Both links are optional; "exists" stops a tampered form from
            // pointing at a category or supplier that is not there.
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'supplier_id' => ['nullable', 'integer', 'exists:suppliers,id'],

            // A price of zero is not a price: selling something for nothing
            // would make the margin meaningless.
            'buying_price' => ['required', 'numeric', 'gt:0', 'max:99999999'],
            'selling_price' => ['required', 'numeric', 'gt:0', 'max:99999999'],

            // Stock is only ever set when the product is created. After that
            // it changes through stock movements, never by editing a number.
            'stock_quantity' => ['required', 'integer', 'min:0', 'max:1000000'],
            'reorder_level' => ['required', 'integer', 'min:0', 'max:1000000'],

            'barcode' => ['nullable', 'string', 'max:50', $this->uniqueRule('barcode')],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    /**
     * Friendly wording, since these messages are what the shopkeeper reads.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'buying_price.gt' => 'The buying price must be more than zero.',
            'selling_price.gt' => 'The selling price must be more than zero.',
            'category_id.exists' => 'That category no longer exists.',
            'supplier_id.exists' => 'That supplier no longer exists.',
            'image.max' => 'The photo may not be larger than 2 MB.',
            'image.mimes' => 'The photo must be a JPG, PNG or WebP file.',
        ];
    }

    /**
     * The product whose own code should be ignored by the unique rules.
     *
     * Null when creating, because there is nothing to ignore yet.
     */
    protected function ignoreProduct(): ?Product
    {
        return null;
    }

    /**
     * A "unique" rule for a column that ignores the product being edited.
     */
    protected function uniqueRule(string $column): Unique
    {
        $rule = Rule::unique(Product::class, $column);

        if ($product = $this->ignoreProduct()) {
            $rule->ignore($product);
        }

        return $rule;
    }
}
