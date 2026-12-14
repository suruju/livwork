<?php

namespace App\Actions\Host;

use App\Enums\AccommodationReservationStatus;
use App\Models\AccommodationReservation;

class DeclineAccommodationReservation
{
    public function handle(AccommodationReservation $reservation, ?string $hostResponse = null): AccommodationReservation
    {
        $reservation->update([
            'status' => AccommodationReservationStatus::Declined,
            'host_response' => $hostResponse,
        ]);

        return $reservation->refresh();
    }
}
