<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateGoogleLoginSettingsRequest;
use App\Services\Social\GoogleLoginSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class GoogleLoginController extends Controller
{
    public function edit(GoogleLoginSettings $settings): View
    {
        return view('admin.services.google-login', [
            'enabled' => $settings->enabled(),
            'clientId' => $settings->clientId(),
            'hasClientSecret' => $settings->hasClientSecret(),
            'redirectUri' => $settings->redirectUri(),
            'configured' => $settings->isConfigured(),
        ]);
    }

    public function update(UpdateGoogleLoginSettingsRequest $request, GoogleLoginSettings $settings): RedirectResponse
    {
        $validated = $request->validated();
        $enabled = $request->boolean('enabled');
        $clientId = filled($validated['client_id'] ?? null) ? trim((string) $validated['client_id']) : $settings->clientId();
        $secretProvided = filled($validated['client_secret'] ?? null);
        $clearSecret = $request->boolean('clear_client_secret');
        $hasSecret = $clearSecret ? false : ($secretProvided || $settings->hasClientSecret());

        if ($enabled && (blank($clientId) || ! $hasSecret)) {
            throw ValidationException::withMessages([
                'client_id' => __('Enter the Google client ID and client secret, or turn Google Login off.'),
            ]);
        }

        $settings->update(
            $enabled,
            $validated['client_id'] ?? null,
            $secretProvided ? (string) $validated['client_secret'] : null,
            $validated['redirect_uri'] ?? null,
            $clearSecret,
        );

        return back()->with('status', __('Google login settings updated.'));
    }
}
