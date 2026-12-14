<?php

namespace App\Actions\Student;

use App\Enums\AccommodationReservationStatus;
use App\Models\AccommodationReservation;

class CancelAccommodationReservation
{
    public function handle(AccommodationReservation $reservation): AccommodationReservation
    {
        $reservation->update([
            'status' => AccommodationReservationStatus::Cancelled,
            'cancelled_at' => now(),
        ]);

        return $reservation->refresh();
    }
}
