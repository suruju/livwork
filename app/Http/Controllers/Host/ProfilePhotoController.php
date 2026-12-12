<?php

namespace App\Http\Controllers\Host;

use App\Actions\Host\UploadHostProfilePhoto;
use App\Http\Controllers\Controller;
use App\Http\Requests\Host\StoreHostProfilePhotoRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ProfilePhotoController extends Controller
{
    public function store(StoreHostProfilePhotoRequest $request, UploadHostProfilePhoto $uploadPhoto): RedirectResponse
    {
        $uploadPhoto->handle(
            $request->user()->hostProfileOrCreate(),
            $request->file('photo'),
        );

        return back()->with('status', __('Profile photo updated.'));
    }

    public function destroy(Request $request, UploadHostProfilePhoto $deletePhoto): RedirectResponse
    {
        $deletePhoto->delete($request->user()->hostProfileOrCreate());

        return back()->with('status', __('Profile photo removed.'));
    }
}
