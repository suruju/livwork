<?php

namespace App\Actions\Student;

use App\Enums\HousingInquiryStatus;
use App\Models\HousingInquiry;
use App\Models\Property;
use App\Models\StudentProfile;

class SubmitHousingInquiry
{
    public function handle(
        StudentProfile $profile,
        Property $property,
        string $message,
        string $moveInDate,
        int $stayMonths,
        int $guests,
    ): HousingInquiry {
        $inquiry = $profile->housingInquiries()->firstOrCreate(
            ['property_id' => $property->id],
            [
                'status' => HousingInquiryStatus::Pending,
                'message' => $message,
                'move_in_date' => $moveInDate,
                'stay_months' => $stayMonths,
                'guests' => $guests,
                'status_updated_at' => now(),
            ],
        );

        if ($inquiry->wasRecentlyCreated) {
            $inquiry->messages()->create([
                'sender_id' => $profile->user_id,
                'body' => $message,
            ]);
        }

        return $inquiry;
    }
}
