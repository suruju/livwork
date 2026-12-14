<?php

namespace App\Services\Housing;

use App\Enums\AccommodationReservationStatus;
use App\Models\AccommodationReservation;
use App\Models\Property;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;

class AccommodationAvailability
{
    public function capacity(Property $property): int
    {
        return max(1, (int) ($property->available_rooms ?? 1));
    }

    /**
     * Count confirmed reservations overlapping the [checkIn, checkOut) range.
     * Adjacent stays (one checks out the day another checks in) do not overlap.
     */
    public function confirmedOverlappingCount(
        Property $property,
        CarbonInterface $checkIn,
        CarbonInterface $checkOut,
        ?int $excludeReservationId = null,
    ): int {
        return AccommodationReservation::query()
            ->where('property_id', $property->id)
            ->where('status', AccommodationReservationStatus::Confirmed)
            ->where('check_in', '<', $checkOut->format('Y-m-d'))
            ->where('check_out', '>', $checkIn->format('Y-m-d'))
            ->when($excludeReservationId !== null, fn (Builder $query): Builder => $query->whereKeyNot($excludeReservationId))
            ->count();
    }

    public function isAvailable(
        Property $property,
        CarbonInterface $checkIn,
        CarbonInterface $checkOut,
        ?int $excludeReservationId = null,
    ): bool {
        return $this->confirmedOverlappingCount($property, $checkIn, $checkOut, $excludeReservationId) < $this->capacity($property);
    }

    /**
     * Furthest check-in date a reservation may start, honouring the listing's
     * advance-reservation / advance-booking settings (12 months by default).
     */
    public function furthestCheckIn(Property $property): CarbonInterface
    {
        $months = $property->max_advance_reservation_months
            ?? ($property->advance_booking_allowed ? $property->max_advance_booking_months : null)
            ?? 12;

        return now()->addMonths((int) $months)->endOfDay();
    }
}
