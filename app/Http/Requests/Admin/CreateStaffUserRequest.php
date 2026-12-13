<?php

namespace App\Http\Requests\Admin;

use App\Actions\Fortify\PasswordValidationRules;
use App\Rules\NotDisposableEmail;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class CreateStaffUserRequest extends FormRequest
{
    use PasswordValidationRules;

    public function authorize(): bool
    {
        return $this->user()?->canAccessAdminSegment('role_management', 'manage') ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email'),
                new NotDisposableEmail,
            ],
            'password' => $this->passwordRules(),
            'staff_role_id' => ['nullable', 'integer', 'exists:admin_roles,id'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if (empty($this->input('staff_role_id')) && ! $this->user()?->isSuperAdmin()) {
                $validator->errors()->add('staff_role_id', __('Choose a staff role for this user. Only super administrators can create full-access accounts.'));
            }
        });
    }
}
