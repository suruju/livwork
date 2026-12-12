<?php

namespace App\Actions\Student;

use App\Enums\ApplicationStatus;
use App\Models\Application;

class WithdrawApplication
{
    public function handle(Application $application): void
    {
        $application->update([
            'status' => ApplicationStatus::Withdrawn,
            'status_updated_at' => now(),
        ]);
    }
}
