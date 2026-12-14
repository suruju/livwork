<?php

namespace App\Http\Requests\Student;

use App\Enums\AccommodationReservationStatus;
use App\Models\AccommodationReservation;
use App\Models\Property;
use App\Services\Housing\AccommodationAvailability;
use Carbon\Carbon;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class StoreAccommodationReservationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isStudent() ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Property $property */
        $property = $this->route('property');

        return [
            'check_in' => ['required', 'date', 'after_or_equal:today'],
            'check_out' => ['required', 'date', 'after:check_in'],
            'guests' => ['required', 'integer', 'min:1', 'max:'.min(10, max(1, $property->max_guests))],
            'message' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            /** @var Property $property */
            $property = $this->route('property');
            $checkIn = $this->input('check_in');
            $checkOut = $this->input('check_out');

            if (! is_string($checkIn) || ! is_string($checkOut) || $validator->errors()->isNotEmpty()) {
                return;
            }

            $in = Carbon::parse($checkIn)->startOfDay();
            $out = Carbon::parse($checkOut)->startOfDay();
            $availability = app(AccommodationAvailability::class);

            $check = function (bool $valid, string $attribute, string $message) use ($validator): void {
                if (! $valid) {
                    $validator->errors()->add($attribute, $message);
                }
            };

            $check(
                $in->greaterThanOrEqualTo($property->available_from),
                'check_in',
                __('Check-in cannot be before the available-from date (:date).', ['date' => $property->available_from->format('j M Y')]),
            );

            if ($property->available_until) {
                $check(
                    $out->lessThanOrEqualTo($property->available_until),
                    'check_out',
                    __('Check-out cannot be after the available-until date (:date).', ['date' => $property->available_until->format('j M Y')]),
                );
            }

            $check(
                $out->greaterThanOrEqualTo($in->copy()->addMonths($property->minimum_stay_months)),
                'check_out',
                __('This stay must be at least :count month(s) long.', ['count' => $property->minimum_stay_months]),
            );

            if ($property->maximum_stay_months) {
                $check(
                    $out->lessThanOrEqualTo($in->copy()->addMonths($property->maximum_stay_months)),
                    'check_out',
                    __('This stay cannot be longer than :count month(s).', ['count' => $property->maximum_stay_months]),
                );
            }

            $check(
                $in->lessThanOrEqualTo($availability->furthestCheckIn($property)),
                'check_in',
                __('This listing does not accept reservations that far ahead.'),
            );

            $check(
                $availability->isAvailable($property, $in, $out),
                'check_in',
                __('These dates are no longer available for this listing.'),
            );

            $duplicate = AccommodationReservation::query()
                ->where('property_id', $property->id)
                ->where('user_id', $this->user()->id)
                ->whereIn('status', [AccommodationReservationStatus::Pending, AccommodationReservationStatus::Confirmed])
                ->where('check_in', '<', $out->format('Y-m-d'))
                ->where('check_out', '>', $in->format('Y-m-d'))
                ->exists();

            $check(
                ! $duplicate,
                'check_in',
                __('You already have a reservation request for overlapping dates at this home.'),
            );
        });
    }
}
