<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class AccountSettingsController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        return view('account.settings', [
            'user' => $user,
            'isGoogleAccount' => $user->hasGoogleAccount(),
        ]);
    }
}
