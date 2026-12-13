<?php

namespace App\Http\Requests\Host;

use App\Enums\PropertyType;
use App\Enums\RoomType;
use Closure;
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
            'google_maps_url' => [
                'nullable',
                'url:http,https',
                'max:2048',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! $this->isGoogleMapsHost((string) $value)) {
                        $fail(__('Please paste a Google Maps link (for example a maps.app.goo.gl or google.com/maps link).'));
                    }
                },
            ],
            'monthly_rent' => ['required', 'integer', 'min:0', 'max:100000'],
            'currency' => ['required', Rule::in(array_keys(config('livwork.currencies')))],
            'bills_included' => ['boolean'],
            'deposit' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'available_from' => ['required', 'date'],
            'minimum_stay_months' => ['required', 'integer', 'min:1', 'max:36'],
            'bedrooms' => ['nullable', 'integer', 'min:0', 'max:20'],
            'bathrooms' => ['nullable', 'integer', 'min:0', 'max:20'],
            'area_dimension' => ['nullable', 'string', 'max:80'],
            'max_guests' => ['required', 'integer', 'min:1', 'max:20'],
            'amenities' => ['nullable', 'array', 'max:12'],
            'amenities.*' => ['string', Rule::in(array_keys(config('livwork.property_amenities')))],
            'house_rules' => ['nullable', 'string', 'max:3000'],
            'photos' => ['nullable', 'array', 'max:8'],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }

    private function isGoogleMapsHost(string $url): bool
    {
        $host = parse_url($url, PHP_URL_HOST);

        if (! is_string($host) || $host === '') {
            return false;
        }

        $host = strtolower($host);

        return in_array($host, ['maps.app.goo.gl', 'goo.gl'], true)
            || preg_match('/^(www\.|maps\.)?google\.[a-z]{2,3}$/', $host) === 1
            || preg_match('/^(www\.|maps\.)?google\.[a-z]{2}\.[a-z]{2}$/', $host) === 1;
    }
}
