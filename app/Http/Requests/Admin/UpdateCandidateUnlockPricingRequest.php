<?php

namespace App\Http\Requests\Admin;

use App\Enums\UserRole;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCandidateUnlockPricingRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->role === UserRole::Admin;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'price' => [
                'required',
                'numeric',
                'min:0.01',
                'max:'.((int) config('livwork.candidate_unlock.max_price_minor', 1000000) / 100),
                'decimal:0,2',
            ],
            'currency' => [
                'required',
                'string',
                Rule::in(array_keys(config('livwork.currencies', []))),
            ],
        ];
    }
}
