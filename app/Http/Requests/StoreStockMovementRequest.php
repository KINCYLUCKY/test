<?php

namespace App\Http\Requests;

use App\Enums\StockMovementType;
use App\Models\Product;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Validation for recording a stock movement.
 *
 * The rules change with the movement type: a delivery or a withdrawal needs a
 * positive whole number, while an adjustment may be negative because it can
 * either add stock or take it away.
 */
class StoreStockMovementRequest extends FormRequest
{
    /**
     * Anyone signed in may record stock: staff move stock every day.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * The rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in($this->recordableTypes())],

            // The product has to exist and still be in the catalogue; a
            // deleted product should not collect new movements.
            'product_id' => [
                'required',
                'integer',
                Rule::exists('products', 'id')->whereNull('deleted_at'),
            ],

            // Only meaningful for an adjustment. "set" replaces the level,
            // "delta" adds to or subtracts from it.
            'mode' => ['nullable', Rule::in(['set', 'delta'])],

            'quantity' => $this->quantityRules(),

            'reason' => ['nullable', 'string', 'max:255'],
            'reference' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * Extra checks that need the product's current stock level.
     *
     * The service repeats these inside the database transaction; the check
     * here exists so the shopkeeper sees a friendly message next to the field
     * instead of a straight redirect.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->input('type') !== StockMovementType::Out->value) {
                    return;
                }

                // If the quantity itself is missing or nonsense, the stock
                // comparison below would only add noise.
                if ($validator->errors()->has('quantity') || $validator->errors()->has('product_id')) {
                    return;
                }

                $product = Product::query()->find($this->input('product_id'));

                if ($product instanceof Product && (int) $this->input('quantity') > $product->stock_quantity) {
                    $validator->errors()->add(
                        'quantity',
                        "Only {$product->stock_quantity} {$product->name} are in stock, so you cannot take out {$this->input('quantity')}."
                    );
                }
            },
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
            'type.in' => 'Choose stock in, stock out or an adjustment.',
            'product_id.required' => 'Choose the product whose stock is moving.',
            'product_id.exists' => 'That product is no longer in the catalogue.',
            'quantity.required' => 'Enter a quantity.',
            'quantity.integer' => 'The quantity must be a whole number.',
            'quantity.min' => 'The quantity must be positive.',
            'quantity.not_in' => 'An adjustment of zero changes nothing. Enter a number other than zero.',
            'mode.in' => 'Choose whether to set the level or add to it.',
        ];
    }

    /**
     * The quantity rules, which depend on the movement being recorded.
     *
     * @return array<int, string>
     */
    private function quantityRules(): array
    {
        $type = $this->input('type');
        $mode = $this->input('mode', 'delta');

        if ($type === StockMovementType::Adjustment->value && $mode === 'set') {
            // Setting an absolute level: the shelf cannot hold minus five.
            return ['required', 'integer', 'min:0', 'max:1000000'];
        }

        if ($type === StockMovementType::Adjustment->value) {
            // Adding to or subtracting from the level: signed, and never zero.
            return ['required', 'integer', 'not_in:0', 'min:-1000000', 'max:1000000'];
        }

        // Stock in and stock out are always positive amounts.
        return ['required', 'integer', 'min:1', 'max:1000000'];
    }

    /**
     * The movement types a shopkeeper may post through this form.
     *
     * @return array<int, string>
     */
    private function recordableTypes(): array
    {
        return array_map(
            fn (StockMovementType $type): string => $type->value,
            StockMovementType::manual(),
        );
    }
}
