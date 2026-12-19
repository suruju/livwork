<?php

namespace App\Http\Requests\Chat;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;

class StoreUserChatMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        $role = $this->user()?->role;

        return $role !== null && in_array($role, UserRole::selfRegistrationOptions(), true);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'body' => ['required', 'string', 'min:2', 'max:5000'],
        ];
    }
}
