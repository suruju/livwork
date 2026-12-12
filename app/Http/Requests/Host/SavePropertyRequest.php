<?php

namespace App\Http\Requests\Host;

use App\Enums\PropertyType;
use App\Enums\RoomType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SavePropertyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isVerifiedHost() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $amenities = $this->input('amenities', []);

        $this->merge([
            'bills_included' => $this->boolean('bills_included'),
            'amenities' => is_array($amenities) ? array_values($amenities) : [],
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:140'],
            'summary' => ['required', 'string', 'max:280'],
            'description' => ['required', 'string', 'max:8000'],
            'property_type' => ['required', Rule::enum(PropertyType::class)],
            'room_type' => ['required', Rule::enum(RoomType::class)],
            'city' => ['required', 'string', 'max:80'],
            'country' => ['required', 'string', 'max:80'],
            'address_area' => ['nullable', 'string', 'max:120'],
            'monthly_rent' => ['required', 'integer', 'min:0', 'max:100000'],
            'currency' => ['required', Rule::in(array_keys(config('livwork.currencies')))],
            'bills_included' => ['boolean'],
            'deposit' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'available_from' => ['required', 'date'],
            'minimum_stay_months' => ['required', 'integer', 'min:1', 'max:36'],
            'bedrooms' => ['nullable', 'integer', 'min:0', 'max:20'],
            'bathrooms' => ['nullable', 'integer', 'min:0', 'max:20'],
            'max_guests' => ['required', 'integer', 'min:1', 'max:20'],
            'amenities' => ['nullable', 'array', 'max:12'],
            'amenities.*' => ['string', Rule::in(array_keys(config('livwork.property_amenities')))],
            'house_rules' => ['nullable', 'string', 'max:3000'],
            'photos' => ['nullable', 'array', 'max:8'],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }
}
