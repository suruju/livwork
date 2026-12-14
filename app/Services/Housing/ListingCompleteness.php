<?php

namespace App\Services\Housing;

use App\Models\Property;

class ListingCompleteness
{
    /**
     * Labels of the required information still missing before this listing
     * can be submitted for review. Optional fields are never listed here.
     *
     * @return array<int, string>
     */
    public function missing(Property $property): array
    {
        $missing = [];

        $required = [
            'title' => __('Listing title'),
            'summary' => __('Short summary'),
            'description' => __('Full description'),
            'accommodation_category' => __('Accommodation category'),
            'property_type' => __('Property type'),
            'room_type' => __('Room type'),
            'city' => __('City'),
            'country' => __('Country'),
            'monthly_rent' => __('Monthly rent'),
            'currency' => __('Currency'),
            'available_from' => __('Available from date'),
            'minimum_stay_months' => __('Minimum stay'),
            'max_guests' => __('Maximum guests'),
        ];

        foreach ($required as $attribute => $label) {
            if (blank($property->{$attribute})) {
                $missing[] = $label;
            }
        }

        if ($property->images->isEmpty()) {
            $missing[] = __('At least one photo');
        }

        if ($property->advance_booking_allowed && blank($property->max_advance_booking_months)) {
            $missing[] = __('Maximum advance booking period');
        }

        if ($property->accepts_reservations) {
            if (blank($property->cancellation_policy)) {
                $missing[] = __('Cancellation policy');
            }

            if (blank($property->check_in_time)) {
                $missing[] = __('Check-in time');
            }

            if (blank($property->check_out_time)) {
                $missing[] = __('Check-out time');
            }

            if ($property->protection_agreement_accepted_at === null) {
                $missing[] = __('Reservation commitment agreement');
            }
        }

        return $missing;
    }

    public function isComplete(Property $property): bool
    {
        return $this->missing($property) === [];
    }
}
