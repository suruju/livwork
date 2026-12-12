<?php

namespace App\Actions\Host;

use App\Models\HostProfile;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class UploadHostProfilePhoto
{
    public function handle(HostProfile $profile, UploadedFile $photo): HostProfile
    {
        $disk = Storage::disk('public');

        if ($profile->avatar_path) {
            $disk->delete($profile->avatar_path);
        }

        $path = $photo->store('host-avatars/'.$profile->user_id, 'public');

        $profile->update(['avatar_path' => $path]);

        return $profile->refresh();
    }

    public function delete(HostProfile $profile): HostProfile
    {
        if ($profile->avatar_path) {
            Storage::disk('public')->delete($profile->avatar_path);
        }

        $profile->update(['avatar_path' => null]);

        return $profile->refresh();
    }
}
