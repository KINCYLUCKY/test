<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validation for the "Business details" card on the settings screen.
 */
class UpdateBusinessSettingsRequest extends FormRequest
{
    /**
     * Only an administrator may change how the shop is presented.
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
            'business_name' => ['required', 'string', 'max:255'],
            'business_email' => ['nullable', 'string', 'email', 'max:255'],
            'business_address' => ['nullable', 'string', 'max:255'],
            'business_phone' => ['nullable', 'string', 'max:50'],
            // The logo is optional. SVG is deliberately not accepted because an
            // SVG can carry a script and would then be served from our domain.
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    /**
     * Friendly wording for the two messages a shopkeeper is most likely to see.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'business_name.required' => 'The business name is what prints on every receipt, so it cannot be blank.',
            'business_email.email' => 'That does not look like an email address.',
            'logo.max' => 'The logo may not be larger than 2 MB.',
            'logo.mimes' => 'The logo must be a JPG, PNG or WebP file.',
        ];
    }
}
