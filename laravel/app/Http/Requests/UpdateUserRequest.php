<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Validation for changing a staff member's role or switching the account off.
 *
 * The request guards against the two ways an administrator could lock
 * themselves out: demoting their own account and switching it off.
 */
class UpdateUserRequest extends FormRequest
{
    /**
     * Only an administrator may manage other accounts.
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
            'role' => ['required', Rule::enum(UserRole::class)],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    /**
     * Extra checks that compare the change against the signed-in administrator.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                /** @var User $target */
                $target = $this->route('user');

                // Nothing here is about the target changing itself...
                if ($target->isNot($this->user())) {
                    return;
                }

                // ...except being the last administrator standing or switching
                // its own account off, both of which are one-click lockouts.
                if ($this->input('role') !== UserRole::Admin->value) {
                    $validator->errors()->add(
                        'role',
                        'You cannot change your own role away from administrator.',
                    );
                }

                if (! $this->boolean('is_active')) {
                    $validator->errors()->add(
                        'is_active',
                        'You cannot switch off the account you are signed in with.',
                    );
                }
            },
        ];
    }

    /**
     * Friendly wording for the role field.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'role.required' => 'Choose a role.',
            'role.enum' => 'Choose either administrator or staff.',
        ];
    }
}
