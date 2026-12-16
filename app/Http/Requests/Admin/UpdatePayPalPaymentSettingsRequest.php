<?php

namespace App\Http\Requests\Admin;

use App\Enums\UserRole;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdatePayPalPaymentSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === UserRole::Admin;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'enabled' => ['sometimes', 'boolean'],
            'client_id' => ['nullable', 'string', 'max:255'],
            'client_secret' => ['nullable', 'string', 'max:255'],
            'clear_secret' => ['sometimes', 'boolean'],
            'base_url' => ['required', 'url', 'max:255'],
            'webhook_id' => ['nullable', 'string', 'max:255'],
            'mode' => ['required', 'in:sandbox,live'],
            'allow_demo' => ['sometimes', 'boolean'],
        ];
    }
}
