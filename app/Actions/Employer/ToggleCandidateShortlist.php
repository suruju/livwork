<?php

namespace App\Actions\Employer;

use App\Models\JobMatch;

class ToggleCandidateShortlist
{
    public function handle(JobMatch $match): bool
    {
        $isShortlisted = ! $match->isShortlisted();

        $match->update([
            'shortlisted_at' => $isShortlisted ? now() : null,
        ]);

        return $isShortlisted;
    }
}
