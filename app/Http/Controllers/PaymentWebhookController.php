<?php

namespace App\Http\Controllers;

use App\Actions\Employer\UnlockVacancyCandidates;
use App\Actions\Student\CompleteAccommodationReservationPayment;
use App\Actions\Student\CompleteAppointmentPayment;
use App\Models\AccommodationReservationPayment;
use App\Models\AppointmentPayment;
use App\Models\VacancyUnlock;
use App\Services\Payments\FonepayGateway;
use App\Services\Payments\PayPalGateway;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentWebhookController extends Controller
{
    /**
     * PayPal webhook: the transmission signature is verified through the
     * PayPal API before anything is trusted, and completion goes through
     * the same idempotent actions as the browser return path.
     */
    public function paypal(
        Request $request,
        PayPalGateway $payPal,
        CompleteAppointmentPayment $completeAppointmentPayment,
        UnlockVacancyCandidates $unlockVacancyCandidates,
        CompleteAccommodationReservationPayment $completeReservationPayment,
    ): JsonResponse {
        $payload = $request->json()->all();

        $headers = [];

        foreach ($request->headers->all() as $name => $values) {
            $headers[strtolower($name)] = $values[0] ?? null;
        }

        if (! $payPal->verifyWebhook($headers, $payload)) {
            return response()->json(['message' => 'Invalid webhook signature.'], 403);
        }

        $eventType = (string) ($payload['event_type'] ?? '');

        if ($eventType !== 'PAYMENT.CAPTURE.COMPLETED') {
            return response()->json(['received' => true]);
        }

        $resource = $payload['resource'] ?? [];
        $orderId = $resource['supplementary_data']['related_ids']['order_id'] ?? null;
        $captureId = filled($resource['id'] ?? null) ? (string) $resource['id'] : null;
        $amount = $resource['amount'] ?? [];

        if (! filled($orderId) || $captureId === null) {
            return response()->json(['received' => true]);
        }

        $appointmentPayment = AppointmentPayment::query()
            ->where('gateway_reference', $orderId)
            ->first();

        if ($appointmentPayment !== null) {
            if ($this->amountMatches($appointmentPayment->amount_minor, $appointmentPayment->currency, $amount)) {
                $completeAppointmentPayment->handle($appointmentPayment, $orderId, $captureId);
            }

            return response()->json(['received' => true]);
        }

        $unlock = VacancyUnlock::query()
            ->where('gateway_reference', $orderId)
            ->first();

        if ($unlock !== null && $this->amountMatches($unlock->amount, $unlock->currency, $amount)) {
            $unlockVacancyCandidates->completePaid($unlock, $captureId, $captureId);

            return response()->json(['received' => true]);
        }

        $reservationPayment = AccommodationReservationPayment::query()
            ->where('gateway_reference', $orderId)
            ->first();

        if ($reservationPayment !== null && $this->amountMatches($reservationPayment->amount_minor, $reservationPayment->currency, $amount)) {
            $completeReservationPayment->handle($reservationPayment, $orderId, $captureId);
        }

        return response()->json(['received' => true]);
    }

    /**
     * Fonepay webhook: browser/posted parameters are never trusted —
     * confirmation always comes from the server-to-server inquiry.
     */
    public function fonepay(
        Request $request,
        FonepayGateway $fonepay,
        CompleteAppointmentPayment $completeAppointmentPayment,
        UnlockVacancyCandidates $unlockVacancyCandidates,
        CompleteAccommodationReservationPayment $completeReservationPayment,
    ): JsonResponse {
        $params = $request->all();
        $prn = $params['PRN'] ?? $params['prn'] ?? null;

        if (! filled($prn)) {
            return response()->json(['message' => 'Missing PRN.'], 422);
        }

        $appointmentPayment = AppointmentPayment::query()
            ->where('prn', $prn)
            ->first();

        if ($appointmentPayment !== null) {
            if ($fonepay->verifyPrn($prn, $appointmentPayment->amount_minor, $appointmentPayment->currency, $params)) {
                $completeAppointmentPayment->handle($appointmentPayment, $prn);
            }

            return response()->json(['received' => true]);
        }

        $unlock = VacancyUnlock::query()
            ->where('prn', $prn)
            ->first();

        if ($unlock !== null && $fonepay->verifyPrn($prn, $unlock->amount, $unlock->currency, $params)) {
            $unlockVacancyCandidates->completePaid($unlock, $prn);

            return response()->json(['received' => true]);
        }

        $reservationPayment = AccommodationReservationPayment::query()
            ->where('prn', $prn)
            ->first();

        if ($reservationPayment !== null && $fonepay->verifyPrn($prn, $reservationPayment->amount_minor, $reservationPayment->currency, $params)) {
            $completeReservationPayment->handle($reservationPayment, $prn);
        }

        return response()->json(['received' => true]);
    }

    /**
     * @param  array<string, mixed>  $amount
     */
    private function amountMatches(int $expectedMinor, string $expectedCurrency, array $amount): bool
    {
        return ($amount['currency_code'] ?? null) === $expectedCurrency
            && ($amount['value'] ?? null) === number_format($expectedMinor / 100, 2, '.', '');
    }
}
