<?php

namespace App\Actions\Student;

use App\Models\StudentProfile;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class UploadResume
{
    public function handle(StudentProfile $profile, UploadedFile $resume): StudentProfile
    {
        $disk = Storage::disk('local');

        if ($profile->resume_path) {
            $disk->delete($profile->resume_path);
        }

        $path = $resume->store('student-resumes/'.$profile->user_id, 'local');

        $profile->update([
            'resume_path' => $path,
            'resume_original_name' => basename($resume->getClientOriginalName()),
        ]);

        return $profile->refresh();
    }

    public function delete(StudentProfile $profile): StudentProfile
    {
        if ($profile->resume_path) {
            Storage::disk('local')->delete($profile->resume_path);
        }

        $profile->update([
            'resume_path' => null,
            'resume_original_name' => null,
        ]);

        return $profile->refresh();
    }
}
