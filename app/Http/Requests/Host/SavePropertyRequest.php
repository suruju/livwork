<?php

namespace App\Http\Requests\Host;

use App\Enums\AccommodationCategory;
use App\Enums\CancellationPolicy;
use App\Enums\FurnishingStatus;
use App\Enums\PropertyType;
use App\Enums\RoomType;
use App\Enums\SpaceArrangement;
use App\Models\Property;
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
        $safetyFeatures = $this->input('safety_features', []);

        $booleans = [
            'bills_included',
            'address_public',
            'advance_booking_allowed',
            'accepts_reservations',
            'has_storage',
            'owner_lives_on_property',
            'shared_living_room',
            'emergency_contact_available',
            'manager_available_on_arrival',
        ];

        $merged = [
            'amenities' => is_array($amenities) ? array_values($amenities) : [],
            'safety_features' => is_array($safetyFeatures) ? array_values($safetyFeatures) : [],
            'protection_agreement_accepted_at' => $this->protectionAgreementTimestamp(),
        ];

        foreach ($booleans as $field) {
            $merged[$field] = $this->boolean($field);
        }

        $this->merge($merged);
    }

    private function protectionAgreementTimestamp(): ?string
    {
        if ($this->boolean('protection_agreement')) {
            return now()->toDateTimeString();
        }

        $property = $this->route('property');

        return $property instanceof Property
            ? $property->protection_agreement_accepted_at?->toDateTimeString()
            : null;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $policyOptions = config('livwork.property_policy_options', []);
        $maxPerUpload = (int) config('livwork.property_photos.max_per_upload', 8);

        return [
            'title' => ['required', 'string', 'max:140'],
            'summary' => ['required', 'string', 'max:280'],
            'description' => ['required', 'string', 'max:8000'],
            'accommodation_category' => ['nullable', Rule::enum(AccommodationCategory::class)],
            'property_type' => ['required', Rule::enum(PropertyType::class)],
            'room_type' => ['required', Rule::enum(RoomType::class)],
            'city' => ['required', 'string', 'max:80'],
            'country' => ['required', 'string', 'max:80'],
            'address_area' => ['nullable', 'string', 'max:120'],
            'address_line' => ['nullable', 'string', 'max:190'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'address_public' => ['boolean'],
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
            'weekly_rent' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'daily_rent' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'currency' => ['required', Rule::in(array_keys(config('livwork.currencies')))],
            'bills_included' => ['boolean'],
            'deposit' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'utilities_amount' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'internet_amount' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'cleaning_amount' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'other_fees_amount' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'other_fees_label' => ['nullable', 'string', 'max:80', 'required_with:other_fees_amount'],
            'internet_speed_mbps' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'available_from' => ['required', 'date'],
            'available_until' => ['nullable', 'date', 'after_or_equal:available_from'],
            'minimum_stay_months' => ['required', 'integer', 'min:1', 'max:36'],
            'maximum_stay_months' => ['nullable', 'integer', 'min:1', 'max:36', 'gte:minimum_stay_months'],
            'advance_booking_allowed' => ['boolean'],
            'max_advance_booking_months' => ['nullable', 'integer', 'min:1', 'max:36', Rule::requiredIf($this->boolean('advance_booking_allowed'))],
            'bedrooms' => ['nullable', 'integer', 'min:0', 'max:20'],
            'bathrooms' => ['nullable', 'integer', 'min:0', 'max:20'],
            'area_dimension' => ['nullable', 'string', 'max:80'],
            'max_guests' => ['required', 'integer', 'min:1', 'max:20'],
            'available_rooms' => ['nullable', 'integer', 'min:0', 'max:50'],
            'current_residents' => ['nullable', 'integer', 'min:0', 'max:50'],
            'people_sharing_room' => ['nullable', 'integer', 'min:0', 'max:20'],
            'bathroom_arrangement' => ['nullable', Rule::enum(SpaceArrangement::class)],
            'kitchen_arrangement' => ['nullable', Rule::enum(SpaceArrangement::class)],
            'entrance_arrangement' => ['nullable', Rule::enum(SpaceArrangement::class)],
            'furnishing_status' => ['nullable', Rule::enum(FurnishingStatus::class)],
            'bed_type' => ['nullable', 'string', 'max:80'],
            'has_storage' => ['boolean'],
            'owner_lives_on_property' => ['boolean'],
            'shared_living_room' => ['boolean'],
            'cleaning_responsibility' => ['nullable', Rule::in(array_keys($policyOptions['cleaning_responsibility'] ?? []))],
            'cleaning_frequency' => ['nullable', Rule::in(array_keys($policyOptions['cleaning_frequency'] ?? []))],
            'guest_policy' => ['nullable', Rule::in(array_keys($policyOptions['guest_policy'] ?? []))],
            'overnight_guest_policy' => ['nullable', Rule::in(array_keys($policyOptions['overnight_guest_policy'] ?? []))],
            'smoking_policy' => ['nullable', Rule::in(array_keys($policyOptions['smoking_policy'] ?? []))],
            'pet_policy' => ['nullable', Rule::in(array_keys($policyOptions['pet_policy'] ?? []))],
            'alcohol_policy' => ['nullable', Rule::in(array_keys($policyOptions['alcohol_policy'] ?? []))],
            'quiet_hours' => ['nullable', 'string', 'max:80'],
            'safety_features' => ['nullable', 'array', 'max:12'],
            'safety_features.*' => ['string', Rule::in(array_keys(config('livwork.property_safety_features', [])))],
            'emergency_contact_available' => ['boolean'],
            'accepts_reservations' => ['boolean'],
            'max_advance_reservation_months' => ['nullable', 'integer', 'min:1', 'max:36', Rule::requiredIf($this->boolean('accepts_reservations'))],
            'cancellation_policy' => ['nullable', Rule::enum(CancellationPolicy::class), Rule::requiredIf($this->boolean('accepts_reservations'))],
            'check_in_time' => ['nullable', 'date_format:H:i', Rule::requiredIf($this->boolean('accepts_reservations'))],
            'latest_check_in_time' => ['nullable', 'date_format:H:i'],
            'check_out_time' => ['nullable', 'date_format:H:i', Rule::requiredIf($this->boolean('accepts_reservations'))],
            'key_collection_arrangement' => ['nullable', 'string', 'max:190'],
            'manager_available_on_arrival' => ['boolean'],
            'arrival_communication_preference' => ['nullable', 'string', 'max:190'],
            'protection_agreement' => ['nullable', 'boolean'],
            'protection_agreement_accepted_at' => ['nullable', 'date'],
            'amenities' => ['nullable', 'array', 'max:40'],
            'amenities.*' => ['string', Rule::in(array_keys(config('livwork.property_amenities')))],
            'house_rules' => ['nullable', 'string', 'max:3000'],
            'photos' => ['nullable', 'array', 'max:'.$maxPerUpload],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:'.(int) config('livwork.property_photos.max_kb', 5120)],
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
