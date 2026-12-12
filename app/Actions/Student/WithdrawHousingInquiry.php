<?php

namespace App\Actions\Student;

use App\Enums\HousingInquiryStatus;
use App\Models\HousingInquiry;

class WithdrawHousingInquiry
{
    public function handle(HousingInquiry $inquiry): void
    {
        $inquiry->update([
            'status' => HousingInquiryStatus::Withdrawn,
            'status_updated_at' => now(),
        ]);
    }
}
