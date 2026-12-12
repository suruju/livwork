<?php

namespace App\Actions\Student;

use App\Models\StudentProfile;

class UpdateStudentProfile
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(StudentProfile $profile, array $data): StudentProfile
    {
        $profile->fill($data)->save();

        return $profile->refresh();
    }
}
