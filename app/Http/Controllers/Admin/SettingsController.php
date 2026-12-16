<?php

namespace App\Http\Controllers\Admin;

use App\Enums\LocationAutocompleteProvider;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateAccommodationReserveRequest;
use App\Http\Requests\Admin\UpdateAppointmentDepositRequest;
use App\Http\Requests\Admin\UpdateCandidateUnlockPricingRequest;
use App\Http\Requests\Admin\UpdateFreePreviewLimitRequest;
use App\Http\Requests\Admin\UpdateLocationAutocompleteSettingsRequest;
use App\Services\CandidateAccess\CandidateUnlockPricing;
use App\Services\Location\LocationAutocompleteSettings;
use App\Services\Payments\AccommodationReservePricing;
use App\Services\Payments\AppointmentDepositPricing;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function edit(
        CandidateUnlockPricing $pricing,
        LocationAutocompleteSettings $locationSettings,
        AppointmentDepositPricing $appointmentPricing,
        AccommodationReservePricing $accommodationReservePricing,
    ): View {
        return view('admin.settings.edit', [
            'priceMinor' => $pricing->priceMinor(),
            'currency' => $pricing->currency(),
            'freePreviewLimit' => $pricing->freePreviewLimit(),
            'applicantFreePreviewLimit' => $pricing->applicantFreePreviewLimit(),
            'maxFreePreviewLimit' => (int) config('livwork.candidate_unlock.max_free_preview_limit', 50),
            'currencies' => config('livwork.currencies'),
            'threshold' => (int) config('livwork.matching.recommended_threshold', 40),
            'locationProvider' => $locationSettings->provider(),
            'locationProviderOptions' => LocationAutocompleteProvider::options(),
            'photonUrl' => $locationSettings->photonUrl(),
            'googleKeyConfigured' => $locationSettings->hasGoogleApiKey(),
            'appointmentAmountMinor' => $appointmentPricing->amountMinor(),
            'appointmentRefundableMinor' => $appointmentPricing->refundableMinor(),
            'appointmentNonRefundableMinor' => $appointmentPricing->nonRefundableMinor(),
            'appointmentCurrency' => $appointmentPricing->currency(),
            'accommodationAmountMinor' => $accommodationReservePricing->amountMinor(),
            'accommodationRefundableMinor' => $accommodationReservePricing->refundableMinor(),
            'accommodationNonRefundableMinor' => $accommodationReservePricing->nonRefundableMinor(),
            'accommodationHostReleaseMinor' => $accommodationReservePricing->hostReleaseMinor(),
            'accommodationCurrency' => $accommodationReservePricing->currency(),
        ]);
    }

    public function update(
        UpdateCandidateUnlockPricingRequest $request,
        CandidateUnlockPricing $pricing,
    ): RedirectResponse {
        $validated = $request->validated();

        $pricing->update(
            (int) round((float) $validated['price'] * 100),
            $validated['currency'],
        );

        return back()->with('status', __('Candidate unlock pricing updated.'));
    }

    public function updateFreePreview(
        UpdateFreePreviewLimitRequest $request,
        CandidateUnlockPricing $pricing,
    ): RedirectResponse {
        $pricing->updateFreePreviewLimit((int) $request->validated('free_preview_limit'));

        return back()->with('status', __('Free preview limit updated.'));
    }

    public function updateApplicantFreePreview(
        UpdateFreePreviewLimitRequest $request,
        CandidateUnlockPricing $pricing,
    ): RedirectResponse {
        $pricing->updateApplicantFreePreviewLimit((int) $request->validated('free_preview_limit'));

        return back()->with('status', __('Free applicant preview limit updated.'));
    }

    public function updateAppointmentDeposit(
        UpdateAppointmentDepositRequest $request,
        AppointmentDepositPricing $appointmentPricing,
    ): RedirectResponse {
        $validated = $request->validated();

        $appointmentPricing->update(
            (int) round((float) $validated['appointment_amount'] * 100),
            (int) round((float) $validated['refundable_amount'] * 100),
        );

        return back()->with('status', __('Appointment deposit updated.'));
    }

    public function updateAccommodationReserve(
        UpdateAccommodationReserveRequest $request,
        AccommodationReservePricing $accommodationReservePricing,
    ): RedirectResponse {
        $validated = $request->validated();

        $accommodationReservePricing->update(
            (int) round((float) $validated['accommodation_amount'] * 100),
            (int) round((float) $validated['accommodation_refundable_amount'] * 100),
            isset($validated['accommodation_host_release_amount']) && $validated['accommodation_host_release_amount'] !== null
                ? (int) round((float) $validated['accommodation_host_release_amount'] * 100)
                : null,
        );

        return back()->with('status', __('Accommodation reserve deposit updated.'));
    }

    public function updateLocationAutocomplete(
        UpdateLocationAutocompleteSettingsRequest $request,
        LocationAutocompleteSettings $settings,
    ): RedirectResponse {
        $validated = $request->validated();

        $settings->update(
            LocationAutocompleteProvider::from($validated['provider']),
            $validated['photon_url'] ?? null,
            $validated['google_api_key'] ?? null,
            $request->boolean('clear_google_api_key'),
        );

        return back()->with('status', __('Location autocomplete settings updated.'));
    }
}
