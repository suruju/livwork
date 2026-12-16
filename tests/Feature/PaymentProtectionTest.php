<?php

namespace Tests\Feature;

use App\Enums\AccommodationReservationPaymentStatus;
use App\Enums\AccommodationReservationStatus;
use App\Enums\PropertyStatus;
use App\Enums\ReservationCancellationRequestStatus;
use App\Models\AccommodationReservation;
use App\Models\AccommodationReservationPayment;
use App\Models\HostProfile;
use App\Models\Property;
use App\Models\StudentProfile;
use App\Models\User;
use App\Notifications\AccommodationReservationCancellationMailNotification;
use App\Notifications\AccommodationReservationCancellationNotification;
use App\Services\Payments\AccommodationReservePricing;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class PaymentProtectionTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();

        app(AccommodationReservePricing::class)->update(20000, 20000, 15000);
    }

    public function test_paypal_protection_lifecycle_releases_owner_amount_and_refunds_remainder(): void
    {
        config([
            'livwork.appointment.gateways.paypal.client_id' => 'client-id',
            'livwork.appointment.gateways.paypal.client_secret' => 'client-secret',
        ]);

        Http::fake([
            'api-m.sandbox.paypal.com/v1/oauth2/token' => Http::response(['access_token' => 'token-1']),
            'api-m.sandbox.paypal.com/v2/checkout/orders' => Http::response([
                'id' => 'ORDER-P1',
                'links' => [['rel' => 'approve', 'href' => 'https://www.sandbox.paypal.com/checkoutnow?token=ORDER-P1']],
            ], 201),
            'api-m.sandbox.paypal.com/v2/checkout/orders/ORDER-P1/capture' => Http::response([
                'id' => 'ORDER-P1',
                'status' => 'COMPLETED',
                'purchase_units' => [[
                    'payments' => [
                        'captures' => [[
                            'id' => 'CAPTURE-P1',
                            'amount' => ['currency_code' => 'USD', 'value' => '200.00'],
                        ]],
                    ],
                ]],
            ], 201),
            'api-m.sandbox.paypal.com/v2/payments/captures/CAPTURE-P1/refund' => Http::response([
                'id' => 'REFUND-P1',
                'status' => 'COMPLETED',
            ]),
        ]);

        [$host, $property] = $this->eligibleProperty(['available_from' => now()->subDay()->format('Y-m-d')]);
        [$student] = $this->student();

        $this->actingAs($student)
            ->post(route('student.accommodation-reservations.store', $property), $this->payload([
                'gateway' => 'paypal',
                'agreed' => '1',
            ]))
            ->assertRedirect('https://www.sandbox.paypal.com/checkoutnow?token=ORDER-P1');

        $payment = AccommodationReservationPayment::query()->firstOrFail();
        $reservation = $payment->reservation;

        $this->assertSame(AccommodationReservationPaymentStatus::PendingCheckout, $payment->status);
        $this->assertSame(20000, $payment->amount_minor);
        $this->assertSame(15000, $payment->host_release_minor);
        $this->assertSame('ORDER-P1', $payment->gateway_reference);

        $this->actingAs($student)
            ->get(route('student.accommodation-reservations.payments.return', [$reservation, 'paypal']).'?token=ORDER-P1')
            ->assertRedirect(route('student.accommodation-reservations.show', $reservation));

        $payment->refresh();
        $this->assertSame(AccommodationReservationPaymentStatus::Held, $payment->status);
        $this->assertSame('CAPTURE-P1', $payment->capture_reference);

        $this->actingAs($host)
            ->patch(route('host.reservations.confirm', $reservation))
            ->assertRedirect();

        $this->assertSame(AccommodationReservationStatus::Confirmed, $reservation->fresh()->status);
        $this->assertSame(AccommodationReservationPaymentStatus::Confirmed, $payment->refresh()->status);

        $this->actingAs($student)
            ->post(route('student.accommodation-reservations.arrive', $reservation))
            ->assertRedirect();

        $this->assertSame(AccommodationReservationPaymentStatus::ArrivalReported, $payment->refresh()->status);

        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->patch(route('admin.accommodation-payments.release', $payment))
            ->assertSessionHasErrors('gateway');

        $this->assertSame(AccommodationReservationPaymentStatus::ArrivalReported, $payment->refresh()->status);

        $this->actingAs($admin)
            ->patch(route('admin.accommodation-payments.release', $payment), ['external_confirmation' => '1'])
            ->assertSessionHas('status');

        $payment->refresh();
        $this->assertSame(AccommodationReservationPaymentStatus::Released, $payment->status);
        $this->assertSame($admin->id, $payment->released_by);
        $this->assertSame('REFUND-P1', $payment->refund_reference);
    }

    public function test_host_decline_in_demo_refunds_the_protection_amount(): void
    {
        [$host, $property] = $this->eligibleProperty();
        [$student] = $this->student();

        $reservation = $this->storeReservation($student, $property);

        $payment = $reservation->payment;
        $this->assertNotNull($payment);
        $this->assertSame(AccommodationReservationPaymentStatus::Held, $payment->status);
        $this->assertSame('demo', $payment->gateway_mode);

        $this->actingAs($host)
            ->patch(route('host.reservations.decline', $reservation))
            ->assertRedirect();

        $payment->refresh();
        $this->assertSame(AccommodationReservationPaymentStatus::Refunded, $payment->status);
        $this->assertStringStartsWith('DEMO-REFUND-', $payment->refund_reference);
    }

    public function test_expired_pending_request_is_cancelled_and_refunded(): void
    {
        [$host, $property] = $this->eligibleProperty();
        [$student] = $this->student();

        $reservation = $this->storeReservation($student, $property);
        $reservation->forceFill(['created_at' => now()->subDays(4)])->save();

        $this->artisan('accommodation-reservations:expire-pending')->assertSuccessful();

        $this->assertSame(AccommodationReservationStatus::Cancelled, $reservation->fresh()->status);
        $this->assertSame(AccommodationReservationPaymentStatus::Refunded, $reservation->payment->refresh()->status);
    }

    public function test_student_cancelling_a_confirmed_strict_reservation_forfeits_the_deposit(): void
    {
        [$host, $property] = $this->eligibleProperty(['cancellation_policy' => 'strict']);
        [$student] = $this->student();

        $reservation = $this->storeReservation($student, $property, [
            'check_in' => now()->addDays(10)->format('Y-m-d'),
            'check_out' => now()->addMonths(2)->format('Y-m-d'),
        ]);

        $this->actingAs($host)->patch(route('host.reservations.confirm', $reservation))->assertRedirect();

        $this->actingAs($student)
            ->patch(route('student.accommodation-reservations.cancel', $reservation))
            ->assertRedirect();

        $this->assertSame(AccommodationReservationStatus::Cancelled, $reservation->fresh()->status);
        $this->assertSame(AccommodationReservationPaymentStatus::Forfeited, $reservation->payment->refresh()->status);
    }

    public function test_fonepay_return_without_inquiry_is_rejected_for_protection_payments(): void
    {
        config([
            'livwork.appointment.gateways.fonepay.merchant_id' => 'FBOKDEMO',
            'livwork.appointment.gateways.fonepay.secret_key' => 'fonepay-secret',
            'livwork.appointment.gateways.fonepay.gateway_url' => 'https://fonepay.example/gateway',
            'livwork.appointment.gateways.fonepay.inquiry_url' => null,
        ]);

        [$host, $property] = $this->eligibleProperty();
        [$student] = $this->student();

        $this->actingAs($student)
            ->post(route('student.accommodation-reservations.store', $property), $this->payload([
                'gateway' => 'fonepay',
                'agreed' => '1',
            ]))
            ->assertRedirect();

        $payment = AccommodationReservationPayment::query()->firstOrFail();
        $this->assertSame(AccommodationReservationPaymentStatus::PendingCheckout, $payment->status);

        $this->actingAs($student)
            ->get(route('student.accommodation-reservations.payments.return', [$payment->reservation, 'fonepay']).'?'.http_build_query([
                'PRN' => $payment->prn,
                'payment_status' => 'true',
            ]))
            ->assertSessionHasErrors('payment');

        $this->assertSame(AccommodationReservationPaymentStatus::PendingCheckout, $payment->refresh()->status);
    }

    public function test_non_eligible_listing_keeps_the_free_request_flow_without_payment(): void
    {
        [$host, $property] = $this->eligibleProperty(['protection_agreement_accepted_at' => null]);
        [$student] = $this->student();

        $reservation = $this->storeReservation($student, $property);

        $this->assertNull($reservation->payment);
        $this->assertDatabaseMissing('accommodation_reservation_payments', [
            'accommodation_reservation_id' => $reservation->id,
        ]);
    }

    public function test_owner_cancellation_request_flows_through_admin_and_seeker_until_badge_is_removed(): void
    {
        [$host, $property] = $this->eligibleProperty();
        [$student] = $this->student();

        $reservation = $this->storeReservation($student, $property);

        $this->actingAs($host)->patch(route('host.reservations.confirm', $reservation))->assertRedirect();
        $this->assertTrue($property->fresh()->isReserved());

        $this->actingAs($host)
            ->post(route('host.reservations.cancellation-request.store', $reservation), [
                'cancellation_reason' => 'The student told me their visa was refused and they cannot travel.',
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $reservation->refresh();
        $this->assertSame(ReservationCancellationRequestStatus::PendingAdminReview, $reservation->cancellation_request_status);

        // Badge stays while the request is pending.
        $this->get(route('housing.index'))->assertOk()->assertSee('Reserved');

        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('admin.reservation-cancellations.index'))
            ->assertOk()
            ->assertSee('visa was refused');

        $this->actingAs($admin)
            ->patch(route('admin.reservation-cancellations.request-confirmation', $reservation))
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertSame(
            ReservationCancellationRequestStatus::PendingSeekerConfirmation,
            $reservation->fresh()->cancellation_request_status,
        );

        $this->actingAs($student)
            ->get(route('student.accommodation-reservations.show', $reservation))
            ->assertOk()
            ->assertSee('Cancellation confirmation needed')
            ->assertSee('visa was refused');

        $this->actingAs($student)
            ->post(route('student.accommodation-reservations.cancellation-confirm', $reservation))
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertSame(AccommodationReservationStatus::Cancelled, $reservation->fresh()->status);
        $this->assertSame(
            ReservationCancellationRequestStatus::Confirmed,
            $reservation->fresh()->cancellation_request_status,
        );
        $this->assertSame(AccommodationReservationPaymentStatus::Refunded, $reservation->payment->refresh()->status);
        $this->assertFalse($property->fresh()->isReserved());

        $this->get(route('housing.index'))->assertOk()->assertDontSee('font-bold tracking-widest text-white uppercase', false);
    }

    public function test_student_can_reject_the_owner_cancellation_request(): void
    {
        [$host, $property] = $this->eligibleProperty();
        [$student] = $this->student();

        $reservation = $this->storeReservation($student, $property);

        $this->actingAs($host)->patch(route('host.reservations.confirm', $reservation))->assertRedirect();

        $this->actingAs($host)
            ->post(route('host.reservations.cancellation-request.store', $reservation), [
                'cancellation_reason' => 'Owner needs the room for family.',
            ])
            ->assertRedirect();

        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->patch(route('admin.reservation-cancellations.request-confirmation', $reservation))
            ->assertRedirect();

        $this->actingAs($student)
            ->post(route('student.accommodation-reservations.cancellation-reject', $reservation))
            ->assertRedirect()
            ->assertSessionHas('status');

        $reservation->refresh();
        $this->assertSame(ReservationCancellationRequestStatus::Rejected, $reservation->cancellation_request_status);
        $this->assertSame(AccommodationReservationStatus::Confirmed, $reservation->status);
        $this->assertTrue($property->fresh()->isReserved());
    }

    public function test_host_cannot_request_cancellation_for_a_pending_reservation(): void
    {
        [$host, $property] = $this->eligibleProperty();
        [$student] = $this->student();

        $reservation = $this->storeReservation($student, $property);

        $this->actingAs($host)
            ->post(route('host.reservations.cancellation-request.store', $reservation), [
                'cancellation_reason' => 'Too early to ask.',
            ])
            ->assertForbidden();
    }

    public function test_cancelled_reservation_emails_and_notifies_owner_and_seeker(): void
    {
        [$host, $property] = $this->eligibleProperty();
        [$student] = $this->student();

        $reservation = $this->storeReservation($student, $property);

        $this->actingAs($host)->patch(route('host.reservations.confirm', $reservation))->assertRedirect();

        $this->actingAs($host)
            ->post(route('host.reservations.cancellation-request.store', $reservation), [
                'cancellation_reason' => 'The student told me they cannot travel.',
            ])
            ->assertRedirect();

        $admin = User::factory()->admin()->create();

        Notification::fake();

        $this->actingAs($admin)
            ->patch(route('admin.reservation-cancellations.request-confirmation', $reservation))
            ->assertRedirect();

        $this->actingAs($student)
            ->post(route('student.accommodation-reservations.cancellation-confirm', $reservation))
            ->assertRedirect();

        Notification::assertSentTo($host, AccommodationReservationCancellationNotification::class);
        Notification::assertSentTo($host, AccommodationReservationCancellationMailNotification::class,
            fn ($notification) => $notification->kind === 'cancelled');
        Notification::assertSentTo($student, AccommodationReservationCancellationNotification::class);
        Notification::assertSentTo($student, AccommodationReservationCancellationMailNotification::class,
            fn ($notification) => $notification->kind === 'cancelled');
    }

    public function test_admin_rejection_emails_owner_only_with_admin_note(): void
    {
        [$host, $property] = $this->eligibleProperty();
        [$student] = $this->student();

        $reservation = $this->storeReservation($student, $property);

        $this->actingAs($host)->patch(route('host.reservations.confirm', $reservation))->assertRedirect();

        $this->actingAs($host)
            ->post(route('host.reservations.cancellation-request.store', $reservation), [
                'cancellation_reason' => 'Owner needs the room for family.',
            ])
            ->assertRedirect();

        $admin = User::factory()->admin()->create();

        Notification::fake();

        $this->actingAs($admin)
            ->patch(route('admin.reservation-cancellations.reject', $reservation), [
                'cancellation_admin_note' => 'Student confirmed they still want the room.',
            ])
            ->assertRedirect();

        Notification::assertSentTo($host, AccommodationReservationCancellationMailNotification::class,
            fn ($notification) => $notification->kind === 'rejected');
        Notification::assertSentTo($host, AccommodationReservationCancellationNotification::class,
            fn ($notification) => str_contains($notification->toArray($host)['message'], 'Student confirmed they still want the room.'));
        Notification::assertNotSentTo($student, AccommodationReservationCancellationMailNotification::class);
        Notification::assertNotSentTo($student, AccommodationReservationCancellationNotification::class);
    }

    public function test_seeker_rejection_emails_owner_only(): void
    {
        [$host, $property] = $this->eligibleProperty();
        [$student] = $this->student();

        $reservation = $this->storeReservation($student, $property);

        $this->actingAs($host)->patch(route('host.reservations.confirm', $reservation))->assertRedirect();

        $this->actingAs($host)
            ->post(route('host.reservations.cancellation-request.store', $reservation), [
                'cancellation_reason' => 'Owner needs the room for family.',
            ])
            ->assertRedirect();

        $admin = User::factory()->admin()->create();

        Notification::fake();

        $this->actingAs($admin)
            ->patch(route('admin.reservation-cancellations.request-confirmation', $reservation), [
                'cancellation_admin_note' => 'Please confirm with the owner.',
            ])
            ->assertRedirect();

        $this->actingAs($student)
            ->post(route('student.accommodation-reservations.cancellation-reject', $reservation))
            ->assertRedirect();

        Notification::assertSentTo($host, AccommodationReservationCancellationMailNotification::class,
            fn ($notification) => $notification->kind === 'rejected');
        Notification::assertNotSentTo($student, AccommodationReservationCancellationMailNotification::class);
    }

    /**
     * @return array{User, Property}
     */
    private function eligibleProperty(array $overrides = []): array
    {
        $host = User::factory()->student()->verifiedHost()->create();
        $hostProfile = $host->hostProfile()->first()
            ?? HostProfile::factory()->for($host)->create();

        $property = Property::factory()->for($hostProfile)->create(array_merge([
            'status' => PropertyStatus::Published,
            'accepts_reservations' => true,
            'protection_agreement_accepted_at' => now(),
            'available_from' => now()->subDay()->format('Y-m-d'),
            'minimum_stay_months' => 1,
            'max_guests' => 2,
            'available_rooms' => 1,
        ], $overrides));

        return [$host, $property];
    }

    /**
     * @return array{User, StudentProfile}
     */
    private function student(): array
    {
        $user = User::factory()->student()->create();
        $profile = StudentProfile::factory()->for($user)->create();

        return [$user, $profile];
    }

    private function storeReservation(User $student, Property $property, array $overrides = []): AccommodationReservation
    {
        $this->actingAs($student)
            ->post(route('student.accommodation-reservations.store', $property), $this->payload($overrides))
            ->assertRedirect();

        return AccommodationReservation::query()->latest('id')->firstOrFail();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'check_in' => now()->format('Y-m-d'),
            'check_out' => now()->addMonths(2)->format('Y-m-d'),
            'guests' => 1,
        ], $overrides);
    }
}
