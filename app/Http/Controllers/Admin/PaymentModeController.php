<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateFonepayPaymentSettingsRequest;
use App\Http\Requests\Admin\UpdatePayPalPaymentSettingsRequest;
use App\Services\Payments\FonepayPaymentSettings;
use App\Services\Payments\PaymentSettings;
use App\Services\Payments\PayPalPaymentSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PaymentModeController extends Controller
{
    public function editPayPal(PayPalPaymentSettings $settings, PaymentSettings $paymentSettings): View
    {
        return view('admin.payment-mode.paypal', [
            'enabled' => $settings->enabled(),
            'clientId' => $settings->clientId(),
            'hasClientSecret' => $settings->hasClientSecret(),
            'baseUrl' => $settings->baseUrl(),
            'webhookId' => $settings->webhookId(),
            'mode' => $paymentSettings->mode(),
            'allowDemo' => $paymentSettings->allowDemo(),
            'configured' => $settings->isConfigured(),
        ]);
    }

    public function updatePayPal(
        UpdatePayPalPaymentSettingsRequest $request,
        PayPalPaymentSettings $settings,
        PaymentSettings $paymentSettings,
    ): RedirectResponse {
        $validated = $request->validated();
        $enabled = $request->boolean('enabled');
        $clientId = filled($validated['client_id'] ?? null) ? trim((string) $validated['client_id']) : $settings->clientId();
        $secretProvided = filled($validated['client_secret'] ?? null);
        $clearSecret = $request->boolean('clear_secret');
        $hasSecret = $clearSecret ? false : ($secretProvided || $settings->hasClientSecret());

        if ($enabled && (blank($clientId) || ! $hasSecret)) {
            throw ValidationException::withMessages([
                'client_id' => __('Enter the PayPal client ID and client secret, or turn PayPal off.'),
            ]);
        }

        $settings->update(
            $enabled,
            $validated['client_id'] ?? null,
            $secretProvided ? (string) $validated['client_secret'] : null,
            $validated['base_url'],
            $validated['webhook_id'] ?? null,
            $clearSecret,
        );

        $paymentSettings->update($validated['mode'], $request->boolean('allow_demo'));

        return back()->with('status', __('PayPal payment settings updated.'));
    }

    public function editFonepay(FonepayPaymentSettings $settings, PaymentSettings $paymentSettings): View
    {
        return view('admin.payment-mode.fonepay', [
            'enabled' => $settings->enabled(),
            'merchantId' => $settings->merchantId(),
            'hasSecretKey' => $settings->hasSecretKey(),
            'gatewayUrl' => $settings->gatewayUrl(),
            'inquiryUrl' => $settings->inquiryUrl(),
            'mode' => $paymentSettings->mode(),
            'allowDemo' => $paymentSettings->allowDemo(),
            'configured' => $settings->isConfigured(),
        ]);
    }

    public function updateFonepay(
        UpdateFonepayPaymentSettingsRequest $request,
        FonepayPaymentSettings $settings,
        PaymentSettings $paymentSettings,
    ): RedirectResponse {
        $validated = $request->validated();
        $enabled = $request->boolean('enabled');
        $merchantId = filled($validated['merchant_id'] ?? null) ? trim((string) $validated['merchant_id']) : $settings->merchantId();
        $secretProvided = filled($validated['secret_key'] ?? null);
        $clearSecret = $request->boolean('clear_secret');
        $hasSecret = $clearSecret ? false : ($secretProvided || $settings->hasSecretKey());
        $inquiryUrl = filled($validated['inquiry_url'] ?? null) ? trim((string) $validated['inquiry_url']) : $settings->inquiryUrl();

        if ($enabled && (blank($merchantId) || ! $hasSecret)) {
            throw ValidationException::withMessages([
                'merchant_id' => __('Enter the Fonepay merchant ID and secret key, or turn Fonepay off.'),
            ]);
        }

        if ($enabled && blank($inquiryUrl)) {
            throw ValidationException::withMessages([
                'inquiry_url' => __('Enter the Fonepay inquiry URL, or turn Fonepay off.'),
            ]);
        }

        $settings->update(
            $enabled,
            $validated['merchant_id'] ?? null,
            $secretProvided ? (string) $validated['secret_key'] : null,
            $validated['gateway_url'],
            $validated['inquiry_url'] ?? null,
            $clearSecret,
        );

        $paymentSettings->update($validated['mode'], $request->boolean('allow_demo'));

        return back()->with('status', __('Fonepay payment settings updated.'));
    }
}
