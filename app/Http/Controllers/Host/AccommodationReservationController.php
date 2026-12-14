<?php

namespace App\Http\Controllers\Host;

use App\Actions\Host\ConfirmAccommodationReservation;
use App\Actions\Host\DeclineAccommodationReservation;
use App\Enums\AccommodationReservationStatus;
use App\Http\Controllers\Controller;
use App\Models\AccommodationReservation;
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

        $reservation->load(['property.hostProfile.user', 'studentProfile.user']);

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

    private function ensureOwnership(Request $request, AccommodationReservation $reservation): void
    {
        $reservation->loadMissing('property.hostProfile');

        abort_unless($reservation->isOwnedByHost($request->user()), 404);
    }
}
