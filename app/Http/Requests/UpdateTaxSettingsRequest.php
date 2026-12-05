<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validation for the "Tax" card on the settings screen.
 */
class UpdateTaxSettingsRequest extends FormRequest
{
    /**
     * Only an administrator may change the VAT rules.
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
            // Kenya's standard rate is 16%. Anything above 100 would be a
            // typo, so the cap keeps the till's arithmetic believable.
            'vat_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'vat_registered' => ['nullable', 'boolean'],
        ];
    }

    /**
     * Friendly wording for the VAT rate message.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'vat_rate.required' => 'Enter a VAT rate, even if it is zero.',
            'vat_rate.numeric' => 'The VAT rate must be a number, such as 16.',
            'vat_rate.min' => 'The VAT rate cannot be less than zero.',
            'vat_rate.max' => 'The VAT rate cannot be more than 100.',
        ];
    }
}
