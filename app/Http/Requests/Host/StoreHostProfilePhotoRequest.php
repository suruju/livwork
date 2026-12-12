<?php

namespace App\Http\Requests\Host;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreHostProfilePhotoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isVerifiedHost() ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }
}
