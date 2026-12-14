<?php

namespace App\Actions\Student;

use App\Enums\AccommodationReservationStatus;
use App\Models\AccommodationReservation;
use App\Models\Property;
use App\Models\StudentProfile;
use App\Models\User;

class CreateAccommodationReservation
{
    /**
     * @param  array{check_in: mixed, check_out: mixed, guests: int, message?: ?string}  $data
     */
    public function handle(Property $property, StudentProfile $studentProfile, User $user, array $data): AccommodationReservation
    {
        return AccommodationReservation::create([
            'property_id' => $property->id,
            'student_profile_id' => $studentProfile->id,
            'user_id' => $user->id,
            'check_in' => $data['check_in'],
            'check_out' => $data['check_out'],
            'guests' => $data['guests'],
            'message' => $data['message'] ?? null,
            'status' => AccommodationReservationStatus::Pending,
        ]);
    }
}
