<?php

namespace App\Actions\Host;

use App\Enums\AccommodationReservationPaymentStatus;
use App\Enums\AccommodationReservationStatus;
use App\Models\AccommodationReservation;
use App\Models\Property;
use App\Services\Housing\AccommodationAvailability;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ConfirmAccommodationReservation
{
    public function __construct(private AccommodationAvailability $availability) {}

    /**
     * Revalidate capacity inside a transaction while holding the property
     * row lock, so two overlapping confirmations cannot both slip through.
     *
     * @throws ValidationException when the dates are now fully booked
     */
    public function handle(AccommodationReservation $reservation, ?string $hostResponse = null): AccommodationReservation
    {
        return DB::transaction(function () use ($reservation, $hostResponse): AccommodationReservation {
            $property = Property::query()
                ->whereKey($reservation->property_id)
                ->lockForUpdate()
                ->firstOrFail();

            $available = $this->availability->isAvailable(
                $property,
                $reservation->check_in,
                $reservation->check_out,
                $reservation->id,
            );

            if (! $available) {
                throw ValidationException::withMessages([
                    'check_in' => __('These dates are now fully booked for this listing.'),
                ]);
            }

            $reservation->update([
                'status' => AccommodationReservationStatus::Confirmed,
                'confirmed_at' => now(),
                'host_response' => $hostResponse ?: $reservation->host_response,
            ]);

            $reservation->payment()
                ->where('status', AccommodationReservationPaymentStatus::Held)
                ->update(['status' => AccommodationReservationPaymentStatus::Confirmed]);

            return $reservation->refresh();
        });
    }
}
