<?php

namespace App\Actions\Host;

use App\Enums\HousingInquiryStatus;
use App\Models\HousingInquiry;

class UpdateHousingInquiryStatus
{
    public function handle(HousingInquiry $inquiry, HousingInquiryStatus $status, ?string $hostResponse): void
    {
        $inquiry->update([
            'status' => $status,
            'host_response' => $hostResponse,
            'status_updated_at' => now(),
        ]);
    }
}
