<?php

namespace App\Http\Requests;

use App\Enums\BulkDeleteType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for the bulk delete tool on the settings screen.
 *
 * The "bulk" field says which book the ticked ids belong to, so a stray id from
 * another table can never be deleted by mixing the two together.
 */
class BulkDeleteRequest extends FormRequest
{
    /**
     * Only an administrator may delete records in bulk.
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
            'bulk' => ['required', Rule::enum(BulkDeleteType::class)],
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ];
    }

    /**
     * Friendly wording for the fields on the tool.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'bulk.required' => 'Choose what you want to delete.',
            'bulk.enum' => 'That kind of record cannot be deleted.',
            'ids.required' => 'Tick at least one record first.',
            'ids.min' => 'Tick at least one record first.',
        ];
    }
}
