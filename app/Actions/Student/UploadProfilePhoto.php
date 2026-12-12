<?php

namespace App\Actions\Student;

use App\Models\StudentProfile;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class UploadProfilePhoto
{
    public function handle(StudentProfile $profile, UploadedFile $photo): StudentProfile
    {
        $disk = Storage::disk('public');

        if ($profile->avatar_path) {
            $disk->delete($profile->avatar_path);
        }

        $path = $photo->store('student-avatars/'.$profile->user_id, 'public');

        $profile->update(['avatar_path' => $path]);

        return $profile->refresh();
    }

    public function delete(StudentProfile $profile): StudentProfile
    {
        if ($profile->avatar_path) {
            Storage::disk('public')->delete($profile->avatar_path);
        }

        $profile->update(['avatar_path' => null]);

        return $profile->refresh();
    }
}
