<?php

namespace App\Http\Controllers\Host;

use App\Http\Controllers\Controller;
use App\Http\Requests\Host\SaveHostProfileRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('host.profile.edit', [
            'profile' => $request->user()->hostProfileOrCreate(),
        ]);
    }

    public function update(SaveHostProfileRequest $request): RedirectResponse
    {
        $request->user()->hostProfileOrCreate()->update($request->validated());

        return to_route('host.profile.edit')->with('status', __('Host profile saved.'));
    }
}
