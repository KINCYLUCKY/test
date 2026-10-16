<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validation for the "Receipt" card on the settings screen.
 */
class UpdateReceiptSettingsRequest extends FormRequest
{
    /**
     * Only an administrator may change what a receipt prints.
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
            'receipt_footer' => ['nullable', 'string', 'max:500'],
            'receipt_show_logo' => ['nullable', 'boolean'],
        ];
    }

    /**
     * Friendly wording for the footer message.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'receipt_footer.max' => 'The receipt footer may not be longer than 500 characters.',
        ];
    }
}
