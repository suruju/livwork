<?php

namespace App\Http\Requests\Chat;

use Illuminate\Foundation\Http\FormRequest;

class StoreAdminChatMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canAccessAdminSegment('chat', 'manage') ?? false;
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
