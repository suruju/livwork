<?php

namespace App\Http\Requests\Admin;

use App\Enums\UserRole;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateFonepayPaymentSettingsRequest extends FormRequest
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
            'merchant_id' => ['nullable', 'string', 'max:255'],
            'secret_key' => ['nullable', 'string', 'max:255'],
            'clear_secret' => ['sometimes', 'boolean'],
            'gateway_url' => ['required', 'url', 'max:255'],
            'inquiry_url' => ['nullable', 'url', 'max:255'],
            'mode' => ['required', 'in:sandbox,live'],
            'allow_demo' => ['sometimes', 'boolean'],
        ];
    }
}
