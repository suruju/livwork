<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Student\CancelAccommodationReservation;
use App\Enums\ReservationCancellationRequestStatus;
use App\Http\Controllers\Controller;
use App\Models\AccommodationReservation;
use App\Models\User;
use App\Notifications\AccommodationReservationCancellationMailNotification;
use App\Notifications\AccommodationReservationCancellationNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReservationCancellationController extends Controller
{
    public function index(): View
    {
        $reservations = AccommodationReservation::query()
            ->with([
                'property.hostProfile.user',
                'studentProfile.user',
                'user',
                'payment',
                'requestedCancellationBy',
                'cancellationReviewedBy',
            ])
            ->whereIn('cancellation_request_status', [
                ReservationCancellationRequestStatus::PendingAdminReview,
                ReservationCancellationRequestStatus::PendingSeekerConfirmation,
            ])
            ->latest('cancellation_requested_at')
            ->latest('id')
            ->paginate(15);

        return view('admin.reservation-cancellations.index', [
            'reservations' => $reservations,
        ]);
    }

    /**
     * Admin has checked the owner's reason with the seeker (or is ready
     * to): send the seeker the in-system confirmation request.
     */
    public function requestSeekerConfirmation(Request $request, AccommodationReservation $reservation): RedirectResponse
    {
        abort_unless($reservation->cancellation_request_status === ReservationCancellationRequestStatus::PendingAdminReview, 422);

        $data = $request->validate([
            'cancellation_admin_note' => ['nullable', 'string', 'max:2000'],
        ]);

        $reservation->update([
            'cancellation_request_status' => ReservationCancellationRequestStatus::PendingSeekerConfirmation,
            'cancellation_admin_note' => $data['cancellation_admin_note'] ?? $reservation->cancellation_admin_note,
            'cancellation_reviewed_at' => now(),
            'cancellation_reviewed_by' => $request->user()->id,
        ]);

        $reservation->loadMissing('user');
        $reservation->user?->notify(new AccommodationReservationCancellationNotification($reservation, 'seeker_confirmation'));

        return back()->with('status', __('Seeker confirmation requested.'));
    }

    /**
     * The admin confirmed with the seeker outside the in-system prompt
     * (or the seeker agreed verbally): cancel now with a full protection
     * refund and remove the Reserved status from the listing.
     */
    public function confirmCancellation(
        Request $request,
        AccommodationReservation $reservation,
        CancelAccommodationReservation $cancelReservation,
    ): RedirectResponse {
        abort_unless($reservation->cancellation_request_status === ReservationCancellationRequestStatus::PendingSeekerConfirmation, 422);
        abort_unless($reservation->isConfirmed(), 422);

        $request->validate([
            'external_confirmation' => ['required', 'accepted'],
        ], [
            'external_confirmation.accepted' => __('Confirm that you have verified the cancellation with the seeker.'),
        ]);

        $data = $request->validate([
            'cancellation_admin_note' => ['nullable', 'string', 'max:2000'],
        ]);

        $cancelReservation->handle($reservation, forceFullRefund: true);

        $reservation->update([
            'cancellation_request_status' => ReservationCancellationRequestStatus::Confirmed,
            'cancellation_admin_note' => $data['cancellation_admin_note'] ?? $reservation->cancellation_admin_note,
            'cancellation_seeker_confirmed_at' => $reservation->cancellation_seeker_confirmed_at ?? now(),
            'cancellation_reviewed_at' => now(),
            'cancellation_reviewed_by' => $request->user()->id,
        ]);

        $reservation->loadMissing(['user', 'property.hostProfile.user', 'payment']);

        // Cancelled: bell + email to BOTH the property owner and the seeker.
        $reservation->user?->notify(new AccommodationReservationCancellationNotification($reservation, 'confirmed'));
        $reservation->user?->notify(new AccommodationReservationCancellationMailNotification($reservation, 'cancelled'));
        $reservation->property?->hostProfile?->user?->notify(new AccommodationReservationCancellationNotification($reservation, 'confirmed'));
        $reservation->property?->hostProfile?->user?->notify(new AccommodationReservationCancellationMailNotification($reservation, 'cancelled'));

        foreach (User::query()->adminsWithSegment('housing')->get() as $admin) {
            if ($admin->id !== $request->user()->id) {
                $admin->notify(new AccommodationReservationCancellationNotification($reservation, 'confirmed'));
            }
        }

        return back()->with('status', __('Reservation cancelled. The Reserved status has been removed from the property.'));
    }

    public function reject(Request $request, AccommodationReservation $reservation): RedirectResponse
    {
        abort_unless($reservation->hasPendingCancellationRequest(), 422);

        $data = $request->validate([
            'cancellation_admin_note' => ['nullable', 'string', 'max:2000'],
        ]);

        $reservation->update([
            'cancellation_request_status' => ReservationCancellationRequestStatus::Rejected,
            'cancellation_admin_note' => $data['cancellation_admin_note'] ?? $reservation->cancellation_admin_note,
            'cancellation_reviewed_at' => now(),
            'cancellation_reviewed_by' => $request->user()->id,
        ]);

        $reservation->loadMissing(['user', 'property.hostProfile.user']);

        // Rejected: bell + email to the property owner ONLY, carrying the
        // rejection status and the admin note. The seeker is not notified.
        $reservation->property?->hostProfile?->user?->notify(new AccommodationReservationCancellationNotification($reservation, 'rejected'));
        $reservation->property?->hostProfile?->user?->notify(new AccommodationReservationCancellationMailNotification($reservation, 'rejected'));

        return back()->with('status', __('Cancellation request rejected. The reservation remains confirmed.'));
    }
}
