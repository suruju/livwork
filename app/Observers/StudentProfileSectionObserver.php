<?php

namespace App\Observers;

use App\Jobs\RefreshStudentJobMatches;
use Illuminate\Database\Eloquent\Model;

class StudentProfileSectionObserver
{
    public function saved(Model $model): void
    {
        $this->refresh($model);
    }

    public function deleted(Model $model): void
    {
        $this->refresh($model);
    }

    private function refresh(Model $model): void
    {
        $profileId = $model->getAttribute('student_profile_id');

        if (is_int($profileId) || is_numeric($profileId)) {
            RefreshStudentJobMatches::dispatch((int) $profileId);
        }
    }
}
