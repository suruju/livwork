<?php

namespace App\Http\Requests\Host;

use App\Enums\HousingInquiryStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateHousingInquiryStatusRequest extends FormRequest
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
            'status' => ['required', Rule::in(array_keys(HousingInquiryStatus::hostOptions()))],
            'host_response' => ['nullable', 'string', 'max:3000'],
        ];
    }
}
