<?php

namespace App\Http\Controllers\Student;

use App\Actions\Student\CancelAccommodationReservation;
use App\Actions\Student\CompleteAccommodationReservationPayment;
use App\Actions\Student\CreateAccommodationReservation;
use App\Enums\AccommodationReservationPaymentStatus;
use App\Enums\ReservationCancellationRequestStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Student\StoreAccommodationReservationRequest;
use App\Models\AccommodationReservation;
use App\Models\AccommodationReservationPayment;
use App\Models\Property;
use App\Models\User;
use App\Notifications\AccommodationReservationCancellationMailNotification;
use App\Notifications\AccommodationReservationCancellationNotification;
use App\Notifications\AccommodationReservationCancelledNotification;
use App\Notifications\AccommodationReservationPaymentUpdatedNotification;
use App\Notifications\AccommodationReservationRequestedNotification;
use App\Services\Payments\AccommodationReservePricing;
use App\Services\Payments\FonepayGateway;
use App\Services\Payments\PaymentSettings;
use App\Services\Payments\PayPalGateway;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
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

        $reservation->load(['property.hostProfile.user', 'studentProfile.user', 'payment']);

        return view('student.accommodation-reservations.show', [
            'reservation' => $reservation,
        ]);
    }

    public function store(
        StoreAccommodationReservationRequest $request,
        Property $property,
        CreateAccommodationReservation $createReservation,
        AccommodationReservePricing $pricing,
        PayPalGateway $payPal,
        FonepayGateway $fonepay,
        PaymentSettings $paymentSettings,
        CompleteAccommodationReservationPayment $completePayment,
    ): RedirectResponse {
        abort_unless($property->isListed(), 404);
        abort_unless($property->accepts_reservations, 403);

        $protected = $pricing->enabled() && $property->isProtectionEligible();

        $gateway = null;
        $gatewayMode = null;

        if ($protected) {
            $preferred = $request->input('gateway') === 'fonepay' ? 'fonepay' : 'paypal';

            if ($preferred === 'paypal' && $payPal->isConfigured()) {
                $gateway = 'paypal';
            } elseif ($preferred === 'fonepay' && $fonepay->isConfigured()) {
                $gateway = 'fonepay';
            } elseif ($payPal->isConfigured()) {
                $gateway = 'paypal';
            } elseif ($fonepay->isConfigured()) {
                $gateway = 'fonepay';
            } elseif ($paymentSettings->allowDemo()) {
                $gateway = 'demo';
            }

            if ($gateway === null) {
                return back()->withErrors(['payment' => __('Payments are not available right now. Please try again later.')]);
            }

            $gatewayMode = $gateway === 'demo' ? 'demo' : $paymentSettings->mode();

            if ($gatewayMode !== 'demo') {
                Validator::make($request->all(), [
                    'gateway' => ['required', 'in:paypal,fonepay'],
                    'agreed' => ['required', 'accepted'],
                ], [
                    'agreed.accepted' => __('Please agree to the protection reservation terms before paying.'),
                ])->validate();
            }
        }

        $reservation = $createReservation->handle(
            $property,
            $request->user()->studentProfileOrCreate(),
            $request->user(),
            $request->validated(),
        );

        if (! $protected) {
            $property->loadMissing('hostProfile.user');

            if ($host = $property->hostProfile?->user) {
                $host->notify(new AccommodationReservationRequestedNotification($reservation));
            }

            return to_route('student.accommodation-reservations.show', $reservation)
                ->with('status', __('Reservation request sent. The host will confirm or decline it.'));
        }

        $payment = AccommodationReservationPayment::create([
            'accommodation_reservation_id' => $reservation->id,
            'user_id' => $request->user()->id,
            'amount_minor' => $pricing->amountMinor(),
            'host_release_minor' => min($pricing->hostReleaseMinor(), $pricing->amountMinor()),
            'currency' => $pricing->currency(),
            'gateway' => $gateway,
            'gateway_mode' => $gatewayMode,
            'status' => AccommodationReservationPaymentStatus::PendingCheckout,
            'expires_at' => now()->addHours($pricing->hostConfirmWindowHours()),
        ]);

        if ($gatewayMode === 'demo') {
            $completePayment->handle($payment, 'DEMO-'.strtoupper(Str::random(10)));

            return to_route('student.accommodation-reservations.show', $reservation)
                ->with('status', __('Reservation request sent. The host will confirm or decline it.'));
        }

        try {
            if ($gateway === 'paypal') {
                $returnUrl = route('student.accommodation-reservations.payments.return', [$reservation, 'paypal']);
                $cancelUrl = route('student.accommodation-reservations.payments.cancel', [$reservation, 'paypal']);
                $order = $payPal->createOrderFor($payment->amount_minor, $payment->currency, 'accres-'.$payment->id, $returnUrl, $cancelUrl);
                $payment->update([
                    'gateway_reference' => $order['id'],
                    'checkout_url' => $order['approval_url'],
                ]);

                return redirect()->away($order['approval_url']);
            }

            $prn = 'AR'.$payment->id.now()->format('YmdHis');
            $payment->update(['prn' => $prn]);
            $returnUrl = route('student.accommodation-reservations.payments.return', [$reservation, 'fonepay']);
            $checkoutUrl = $fonepay->checkoutUrlFor($payment->amount_minor, $payment->currency, $prn, $returnUrl);
            $payment->update(['checkout_url' => $checkoutUrl]);

            return redirect()->away($checkoutUrl);
        } catch (\Throwable $exception) {
            return to_route('student.accommodation-reservations.show', $reservation)
                ->withErrors(['payment' => __('The payment gateway could not start checkout. Please try again. (:message)', ['message' => $exception->getMessage()])]);
        }
    }

    public function paymentReturn(
        Request $request,
        AccommodationReservation $reservation,
        string $gateway,
        PayPalGateway $payPal,
        FonepayGateway $fonepay,
        CompleteAccommodationReservationPayment $completePayment,
    ): RedirectResponse {
        abort_unless($reservation->isOwnedByStudent($request->user()), 404);
        abort_unless(in_array($gateway, ['paypal', 'fonepay'], true), 404);

        $payment = $reservation->payment()->firstOrFail();

        if (! $payment->isPendingCheckout()) {
            return to_route('student.accommodation-reservations.show', $reservation)
                ->with('status', __('Your protection deposit is recorded.'));
        }

        if ($gateway === 'paypal') {
            $orderId = $request->query('token');
            $captureId = null;

            if (filled($orderId)) {
                try {
                    $captureId = $payPal->captureFor((string) $orderId, $payment->amount_minor, $payment->currency);
                } catch (\Throwable) {
                    $captureId = null;
                }
            }

            if ($captureId === null) {
                return to_route('student.accommodation-reservations.show', $reservation)
                    ->withErrors(['payment' => __('Payment could not be verified. Please try again.')]);
            }

            $completePayment->handle($payment, $orderId, $captureId);
        } elseif ($payment->prn !== null && $fonepay->verifyPrn($payment->prn, $payment->amount_minor, $payment->currency, $request->query())) {
            $completePayment->handle($payment, $payment->prn);
        } else {
            return to_route('student.accommodation-reservations.show', $reservation)
                ->withErrors(['payment' => __('Payment could not be verified. Please try again.')]);
        }

        return to_route('student.accommodation-reservations.show', $reservation)
            ->with('status', __('Protection deposit received. The host has been notified and will confirm or decline your request.'));
    }

    public function paymentCancel(Request $request, AccommodationReservation $reservation): RedirectResponse
    {
        abort_unless($reservation->isOwnedByStudent($request->user()), 404);

        return to_route('student.accommodation-reservations.show', $reservation)
            ->with('status', __('Payment cancelled. You can complete it from your reservation when ready.'));
    }

    public function arrive(Request $request, AccommodationReservation $reservation): RedirectResponse
    {
        abort_unless($reservation->isOwnedByStudent($request->user()), 404);
        abort_unless($reservation->isConfirmed(), 403);

        $payment = $reservation->payment()->firstOrFail();
        abort_unless($payment->status === AccommodationReservationPaymentStatus::Confirmed, 403);

        $windowOpen = $reservation->check_in->copy()->startOfDay()->lte(now()->addDays(2));
        $windowNotPassed = $reservation->check_out->copy()->endOfDay()->gte(now());
        abort_unless($windowOpen && $windowNotPassed, 403, __('Arrival can only be confirmed around your check-in dates.'));

        DB::transaction(function () use ($payment, $reservation): void {
            $payment->update([
                'status' => AccommodationReservationPaymentStatus::ArrivalReported,
                'arrived_at' => now(),
            ]);

            $reservation->loadMissing('property.hostProfile.user');
            $reservation->property?->hostProfile?->user?->notify(new AccommodationReservationPaymentUpdatedNotification($reservation, 'arrived'));
        });

        return back()->with('status', __('Arrival confirmed. Thank you — an admin will review and release the protection amount to your host.'));
    }

    public function reportMismatch(Request $request, AccommodationReservation $reservation): RedirectResponse
    {
        abort_unless($reservation->isOwnedByStudent($request->user()), 404);
        abort_unless($reservation->isConfirmed(), 403);

        $payment = $reservation->payment()->firstOrFail();
        abort_unless(in_array($payment->status, [
            AccommodationReservationPaymentStatus::Confirmed,
            AccommodationReservationPaymentStatus::ArrivalReported,
        ], true), 403);

        DB::transaction(function () use ($payment, $reservation): void {
            $payment->update([
                'status' => AccommodationReservationPaymentStatus::Disputed,
                'disputed_at' => now(),
            ]);

            $reservation->loadMissing('property.hostProfile.user');
            $reservation->property?->hostProfile?->user?->notify(new AccommodationReservationPaymentUpdatedNotification($reservation, 'disputed'));
        });

        return back()->with('status', __('Problem reported. The protection amount is frozen while an admin reviews it.'));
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
            // Bell first (synchronous), then the queued mail companion —
            // to the owner and to the seeker (cancellation receipt).
            $host->notify(new AccommodationReservationCancelledNotification($reservation));
            $host->notify(new AccommodationReservationCancellationMailNotification($reservation, 'cancelled'));
        }

        $reservation->user?->notify(new AccommodationReservationCancellationNotification($reservation, 'cancelled'));
        $reservation->user?->notify(new AccommodationReservationCancellationMailNotification($reservation, 'cancelled'));

        return back()->with('status', __('Reservation cancelled.'));
    }

    /**
     * The seeker confirms the owner-requested cancellation an admin sent
     * them: the reservation is cancelled with a full protection refund
     * and the Reserved badge drops from the listing.
     */
    public function confirmCancellation(
        Request $request,
        AccommodationReservation $reservation,
        CancelAccommodationReservation $cancelReservation,
    ): RedirectResponse {
        abort_unless($reservation->isOwnedByStudent($request->user()), 404);
        abort_unless($reservation->cancellation_request_status === ReservationCancellationRequestStatus::PendingSeekerConfirmation, 403);
        abort_unless($reservation->isConfirmed(), 403);

        $cancelReservation->handle($reservation, forceFullRefund: true);

        $reservation->update([
            'cancellation_request_status' => ReservationCancellationRequestStatus::Confirmed,
            'cancellation_seeker_confirmed_at' => now(),
        ]);

        $reservation->loadMissing(['property.hostProfile.user', 'payment']);

        // Cancelled: bell + email to BOTH the property owner and the seeker.
        $reservation->property?->hostProfile?->user?->notify(new AccommodationReservationCancellationNotification($reservation, 'confirmed'));
        $reservation->property?->hostProfile?->user?->notify(new AccommodationReservationCancellationMailNotification($reservation, 'cancelled'));
        $reservation->user?->notify(new AccommodationReservationCancellationNotification($reservation, 'confirmed'));
        $reservation->user?->notify(new AccommodationReservationCancellationMailNotification($reservation, 'cancelled'));

        foreach (User::query()->adminsWithSegment('housing')->get() as $admin) {
            $admin->notify(new AccommodationReservationCancellationNotification($reservation, 'confirmed'));
        }

        return back()->with('status', __('Cancellation confirmed. Your reservation is cancelled and any protection deposit will be refunded.'));
    }

    public function rejectCancellation(Request $request, AccommodationReservation $reservation): RedirectResponse
    {
        abort_unless($reservation->isOwnedByStudent($request->user()), 404);
        abort_unless($reservation->cancellation_request_status === ReservationCancellationRequestStatus::PendingSeekerConfirmation, 403);

        $reservation->update([
            'cancellation_request_status' => ReservationCancellationRequestStatus::Rejected,
            'cancellation_reviewed_at' => now(),
        ]);

        $reservation->loadMissing('property.hostProfile.user');

        // Rejected by the seeker: bell + email to the property owner ONLY
        // (status + admin note), so the owner learns the outcome.
        $reservation->property?->hostProfile?->user?->notify(new AccommodationReservationCancellationNotification($reservation, 'rejected'));
        $reservation->property?->hostProfile?->user?->notify(new AccommodationReservationCancellationMailNotification($reservation, 'rejected'));

        return back()->with('status', __('Cancellation rejected. Your reservation remains confirmed.'));
    }
}
