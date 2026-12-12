<?php

namespace App\Actions\Employer;

use App\Enums\ApplicationStatus;
use App\Models\Application;

class UpdateApplicationStatus
{
    public function handle(Application $application, ApplicationStatus $status): void
    {
        $application->update([
            'status' => $status,
            'status_updated_at' => now(),
        ]);
    }
}
