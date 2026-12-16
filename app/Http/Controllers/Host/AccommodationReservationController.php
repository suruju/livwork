<?php

namespace App\Http\Controllers\Host;

use App\Actions\Host\ConfirmAccommodationReservation;
use App\Actions\Host\DeclineAccommodationReservation;
use App\Enums\AccommodationReservationStatus;
use App\Enums\ReservationCancellationRequestStatus;
use App\Http\Controllers\Controller;
use App\Models\AccommodationReservation;
use App\Models\User;
use App\Notifications\AccommodationReservationCancellationNotification;
use App\Notifications\AccommodationReservationConfirmedNotification;
use App\Notifications\AccommodationReservationDeclinedNotification;
use App\Services\Housing\AccommodationAvailability;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AccommodationReservationController extends Controller
{
    public function __construct(private AccommodationAvailability $availability) {}

    public function index(Request $request): View
    {
        $hostProfile = $request->user()->hostProfileOrCreate();

        $status = $request->query('status');
        $status = in_array($status, [
            AccommodationReservationStatus::Pending->value,
            AccommodationReservationStatus::Confirmed->value,
            AccommodationReservationStatus::Declined->value,
            AccommodationReservationStatus::Cancelled->value,
            'all',
        ], true) ? $status : AccommodationReservationStatus::Pending->value;

        $query = AccommodationReservation::query()
            ->whereHas('property', fn ($query) => $query->where('host_profile_id', $hostProfile->id));

        $counts = (clone $query)
            ->select('status')
            ->selectRaw('count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        return view('host.reservations.index', [
            'reservations' => (clone $query)
                ->with(['property', 'studentProfile.user'])
                ->when($status !== 'all', fn ($query) => $query->where('status', $status))
                ->latest()
                ->latest('id')
                ->paginate(15)
                ->withQueryString(),
            'status' => $status,
            'counts' => [
                'pending' => (int) ($counts[AccommodationReservationStatus::Pending->value] ?? 0),
                'confirmed' => (int) ($counts[AccommodationReservationStatus::Confirmed->value] ?? 0),
                'declined' => (int) ($counts[AccommodationReservationStatus::Declined->value] ?? 0),
                'cancelled' => (int) ($counts[AccommodationReservationStatus::Cancelled->value] ?? 0),
            ],
        ]);
    }

    public function show(Request $request, AccommodationReservation $reservation): View
    {
        $this->ensureOwnership($request, $reservation);

        $reservation->load(['property.hostProfile.user', 'studentProfile.user', 'payment']);

        return view('host.reservations.show', [
            'reservation' => $reservation,
            'datesAvailable' => $this->availability->isAvailable(
                $reservation->property,
                $reservation->check_in,
                $reservation->check_out,
                $reservation->id,
            ),
        ]);
    }

    public function confirm(
        Request $request,
        AccommodationReservation $reservation,
        ConfirmAccommodationReservation $confirmReservation,
    ): RedirectResponse {
        $this->ensureOwnership($request, $reservation);
        abort_unless($reservation->isPending(), 403);

        $data = $request->validate([
            'host_response' => ['nullable', 'string', 'max:2000'],
        ]);

        $confirmReservation->handle($reservation, $data['host_response'] ?? null);

        $reservation->loadMissing('user');
        $reservation->user->notify(new AccommodationReservationConfirmedNotification($reservation));

        return back()->with('status', __('Reservation confirmed.'));
    }

    public function decline(
        Request $request,
        AccommodationReservation $reservation,
        DeclineAccommodationReservation $declineReservation,
    ): RedirectResponse {
        $this->ensureOwnership($request, $reservation);
        abort_unless($reservation->isPending(), 403);

        $data = $request->validate([
            'host_response' => ['nullable', 'string', 'max:2000'],
        ]);

        $declineReservation->handle($reservation, $data['host_response'] ?? null);

        $reservation->loadMissing('user');
        $reservation->user->notify(new AccommodationReservationDeclinedNotification($reservation));

        return back()->with('status', __('Reservation declined.'));
    }

    /**
     * The owner asks an admin to cancel a confirmed reservation (for
     * example because the seeker told them they can no longer come). The
     * reservation — and its Reserved badge — stays in place until an
     * admin has confirmed the reason with the seeker.
     */
    public function requestCancellation(Request $request, AccommodationReservation $reservation): RedirectResponse
    {
        $this->ensureOwnership($request, $reservation);
        abort_unless($reservation->isConfirmed(), 403);
        abort_if($reservation->hasPendingCancellationRequest(), 422);

        $data = $request->validate([
            'cancellation_reason' => ['required', 'string', 'max:2000'],
        ]);

        $reservation->update([
            'cancellation_request_status' => ReservationCancellationRequestStatus::PendingAdminReview,
            'cancellation_reason' => $data['cancellation_reason'],
            'cancellation_requested_at' => now(),
            'cancellation_requested_by' => $request->user()->id,
            'cancellation_admin_note' => null,
            'cancellation_seeker_confirmed_at' => null,
            'cancellation_reviewed_at' => null,
            'cancellation_reviewed_by' => null,
        ]);

        $admins = User::query()->adminsWithSegment('housing')->get();

        foreach ($admins as $admin) {
            $admin->notify(new AccommodationReservationCancellationNotification($reservation, 'requested'));
        }

        return back()->with('status', __('Cancellation requested. An admin will confirm with the student before the reservation is removed.'));
    }

    private function ensureOwnership(Request $request, AccommodationReservation $reservation): void
    {
        $reservation->loadMissing('property.hostProfile');

        abort_unless($reservation->isOwnedByHost($request->user()), 404);
    }
}
