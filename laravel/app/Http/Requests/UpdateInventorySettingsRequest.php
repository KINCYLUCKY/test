<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validation for the "Inventory" card on the settings screen.
 */
class UpdateInventorySettingsRequest extends FormRequest
{
    /**
     * Only an administrator may change the stock defaults.
     */
    public function authorize(): bool
    {
        return $this->user()->isAdmin();
    }

    /**
     * The rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'low_stock_threshold' => ['required', 'integer', 'min:0', 'max:1000000'],
            'default_reorder_level' => ['required', 'integer', 'min:0', 'max:1000000'],
        ];
    }

    /**
     * Friendly wording for the two whole-number fields.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'low_stock_threshold.integer' => 'The low-stock threshold must be a whole number.',
            'default_reorder_level.integer' => 'The default reorder level must be a whole number.',
        ];
    }
}
