<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\RefundAccommodationReservationPayment;
use App\Actions\Admin\ReleaseAccommodationReservationPayment;
use App\Enums\AccommodationReservationPaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\AccommodationReservationPayment;
use App\Notifications\AccommodationReservationPaymentUpdatedNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AccommodationReservationPaymentController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status');
        $status = in_array($status, array_column(AccommodationReservationPaymentStatus::cases(), 'value'), true) ? $status : null;

        $payments = AccommodationReservationPayment::query()
            ->with([
                'reservation.property.hostProfile.user',
                'reservation.studentProfile.user',
                'user',
                'releasedBy',
                'refundedBy',
            ])
            ->when($status !== null, fn ($query) => $query->where('status', $status))
            ->when($status === null, fn ($query) => $query->whereIn('status', [
                AccommodationReservationPaymentStatus::Held,
                AccommodationReservationPaymentStatus::Confirmed,
                AccommodationReservationPaymentStatus::ArrivalReported,
                AccommodationReservationPaymentStatus::Disputed,
            ]))
            ->latest()
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.accommodation-payments.index', [
            'payments' => $payments,
            'status' => $status,
            'statuses' => AccommodationReservationPaymentStatus::cases(),
        ]);
    }

    public function release(
        Request $request,
        AccommodationReservationPayment $payment,
        ReleaseAccommodationReservationPayment $releasePayment,
    ): RedirectResponse {
        $reference = $releasePayment->handle($payment, $request->user(), $request->boolean('external_confirmation'));

        if ($reference === null) {
            return back()->withErrors(['gateway' => __('The release could not be completed. Confirm the owner payout externally and try again.')]);
        }

        return back()->with('status', __('Protection amount released to the property owner.'));
    }

    public function refund(
        Request $request,
        AccommodationReservationPayment $payment,
        RefundAccommodationReservationPayment $refunder,
    ): RedirectResponse {
        abort_unless(in_array($payment->status, [
            AccommodationReservationPaymentStatus::Held,
            AccommodationReservationPaymentStatus::Confirmed,
            AccommodationReservationPaymentStatus::ArrivalReported,
            AccommodationReservationPaymentStatus::Disputed,
        ], true), 422);

        $reference = $refunder->refund($payment, $payment->amount_minor, $request->boolean('external_confirmation'));

        if ($reference === null) {
            return back()->withErrors(['gateway' => __('The refund could not be processed by the payment gateway. No money has been marked as returned.')]);
        }

        $payment->update([
            'status' => AccommodationReservationPaymentStatus::Refunded,
            'refund_reference' => $reference,
            'refunded_at' => now(),
            'refunded_by' => $request->user()->id,
        ]);

        $reservation = $payment->reservation()->with('property.hostProfile.user', 'user')->first();

        if ($reservation !== null) {
            $reservation->user?->notify(new AccommodationReservationPaymentUpdatedNotification($reservation, 'refunded'));
            $reservation->property?->hostProfile?->user?->notify(new AccommodationReservationPaymentUpdatedNotification($reservation, 'refunded'));
        }

        return back()->with('status', __('Protection amount refunded to the student.'));
    }
}
