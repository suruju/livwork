<?php

namespace App\Http\Controllers\Student;

use App\Actions\Student\UploadProfilePhoto;
use App\Http\Controllers\Controller;
use App\Http\Requests\Student\StoreProfilePhotoRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ProfilePhotoController extends Controller
{
    public function store(StoreProfilePhotoRequest $request, UploadProfilePhoto $uploadPhoto): RedirectResponse
    {
        $uploadPhoto->handle(
            $request->user()->studentProfileOrCreate(),
            $request->file('photo'),
        );

        return back()->with('status', __('Profile photo updated.'));
    }

    public function destroy(Request $request, UploadProfilePhoto $deletePhoto): RedirectResponse
    {
        $deletePhoto->delete($request->user()->studentProfileOrCreate());

        return back()->with('status', __('Profile photo removed.'));
    }
}
