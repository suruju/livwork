<?php

namespace App\Http\Requests\Admin;

use App\Enums\UserRole;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateAccommodationReserveRequest extends FormRequest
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
            'accommodation_amount' => [
                'required',
                'numeric',
                'min:0.01',
                'max:10000',
                'decimal:0,2',
            ],
            'accommodation_refundable_amount' => [
                'required',
                'numeric',
                'min:0',
                'lte:accommodation_amount',
                'decimal:0,2',
            ],
            'accommodation_host_release_amount' => [
                'nullable',
                'numeric',
                'min:0',
                'max:10000',
                'decimal:0,2',
            ],
        ];
    }
}
