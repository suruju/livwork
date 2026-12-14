<?php

namespace App\Http\Controllers\Student;

use App\Actions\Student\CancelAccommodationReservation;
use App\Actions\Student\CreateAccommodationReservation;
use App\Http\Controllers\Controller;
use App\Http\Requests\Student\StoreAccommodationReservationRequest;
use App\Models\AccommodationReservation;
use App\Models\Property;
use App\Notifications\AccommodationReservationCancelledNotification;
use App\Notifications\AccommodationReservationRequestedNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AccommodationReservationController extends Controller
{
    public function index(Request $request): View
    {
        return view('student.accommodation-reservations.index', [
            'reservations' => AccommodationReservation::query()
                ->with(['property.hostProfile.user'])
                ->where('user_id', $request->user()->id)
                ->latest()
                ->latest('id')
                ->paginate(10),
        ]);
    }

    public function show(Request $request, AccommodationReservation $reservation): View
    {
        abort_unless($reservation->isOwnedByStudent($request->user()), 404);

        $reservation->load(['property.hostProfile.user', 'studentProfile.user']);

        return view('student.accommodation-reservations.show', [
            'reservation' => $reservation,
        ]);
    }

    public function store(
        StoreAccommodationReservationRequest $request,
        Property $property,
        CreateAccommodationReservation $createReservation,
    ): RedirectResponse {
        abort_unless($property->isListed(), 404);
        abort_unless($property->accepts_reservations, 403);

        $reservation = $createReservation->handle(
            $property,
            $request->user()->studentProfileOrCreate(),
            $request->user(),
            $request->validated(),
        );

        $property->loadMissing('hostProfile.user');

        if ($host = $property->hostProfile?->user) {
            $host->notify(new AccommodationReservationRequestedNotification($reservation));
        }

        return to_route('student.accommodation-reservations.show', $reservation)
            ->with('status', __('Reservation request sent. The host will confirm or decline it.'));
    }

    public function cancel(
        Request $request,
        AccommodationReservation $reservation,
        CancelAccommodationReservation $cancelReservation,
    ): RedirectResponse {
        abort_unless($reservation->isOwnedByStudent($request->user()), 404);

        $canCancel = $reservation->isPending()
            || ($reservation->isConfirmed() && $reservation->check_in->isFuture());

        abort_unless($canCancel, 403);

        $cancelReservation->handle($reservation);

        $reservation->loadMissing('property.hostProfile.user');

        if ($host = $reservation->property?->hostProfile?->user) {
            $host->notify(new AccommodationReservationCancelledNotification($reservation));
        }

        return back()->with('status', __('Reservation cancelled.'));
    }
}
