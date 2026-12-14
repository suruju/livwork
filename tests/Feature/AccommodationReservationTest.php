<?php

namespace Tests\Feature;

use App\Enums\AccommodationReservationStatus;
use App\Enums\PropertyStatus;
use App\Models\AccommodationReservation;
use App\Models\HostProfile;
use App\Models\Property;
use App\Models\StudentProfile;
use App\Models\User;
use App\Notifications\AccommodationReservationCancelledNotification;
use App\Notifications\AccommodationReservationConfirmedNotification;
use App\Notifications\AccommodationReservationDeclinedNotification;
use App\Notifications\AccommodationReservationRequestedNotification;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class AccommodationReservationTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
    }

    public function test_student_can_request_a_reservation_and_the_host_is_notified(): void
    {
        [$hostUser, $property] = $this->acceptingProperty();
        [$student, $profile] = $this->student();

        $response = $this->actingAs($student)
            ->post(route('student.accommodation-reservations.store', $property), [
                'check_in' => now()->addDays(10)->format('Y-m-d'),
                'check_out' => now()->addMonths(2)->format('Y-m-d'),
                'guests' => 1,
                'message' => 'I arrive on the 10th.',
            ]);

        $reservation = AccommodationReservation::query()->firstOrFail();
        $response->assertRedirect(route('student.accommodation-reservations.show', $reservation));

        $this->assertSame(AccommodationReservationStatus::Pending, $reservation->status);
        $this->assertSame($profile->id, $reservation->student_profile_id);

        $this->assertDatabaseHas('notifications', [
            'type' => AccommodationReservationRequestedNotification::class,
            'notifiable_id' => $hostUser->id,
        ]);
    }

    public function test_reservation_request_validation_guards_dates_guests_and_horizon(): void
    {
        [, $property] = $this->acceptingProperty([
            'available_from' => now()->addDays(7)->format('Y-m-d'),
            'minimum_stay_months' => 2,
            'maximum_stay_months' => 12,
            'max_guests' => 2,
            'max_advance_reservation_months' => 1,
        ]);
        [$student] = $this->student();

        $store = fn (array $overrides) => $this->actingAs($student)
            ->post(route('student.accommodation-reservations.store', $property), array_merge([
                'check_in' => now()->addDays(10)->format('Y-m-d'),
                'check_out' => now()->addMonths(3)->format('Y-m-d'),
                'guests' => 1,
            ], $overrides));

        $store(['check_out' => now()->addDays(5)->format('Y-m-d')])->assertSessionHasErrors('check_out');
        $store(['check_in' => now()->addDays(1)->format('Y-m-d'), 'check_out' => now()->addMonths(3)->format('Y-m-d')])->assertSessionHasErrors('check_in');
        $store(['check_out' => now()->addDays(20)->format('Y-m-d')])->assertSessionHasErrors('check_out');
        $store(['guests' => 5])->assertSessionHasErrors('guests');
        $store(['check_in' => now()->addMonths(3)->format('Y-m-d'), 'check_out' => now()->addMonths(6)->format('Y-m-d')])->assertSessionHasErrors('check_in');

        $this->assertDatabaseCount('accommodation_reservations', 0);
    }

    public function test_reservation_requires_a_published_listing_that_accepts_reservations(): void
    {
        [$student] = $this->student();

        [, $notAccepting] = $this->acceptingProperty(['accepts_reservations' => false]);
        $this->actingAs($student)
            ->post(route('student.accommodation-reservations.store', $notAccepting), $this->validPayload())
            ->assertForbidden();

        [, $draft] = $this->acceptingProperty(['status' => PropertyStatus::Draft]);
        $this->actingAs($student)
            ->post(route('student.accommodation-reservations.store', $draft), $this->validPayload())
            ->assertNotFound();

        auth()->logout();

        $this->post(route('student.accommodation-reservations.store', $notAccepting), $this->validPayload())
            ->assertRedirect(route('login'));

        $this->assertDatabaseCount('accommodation_reservations', 0);
    }

    public function test_host_confirmation_blocks_overlapping_requests_at_capacity(): void
    {
        [$hostUser, $property] = $this->acceptingProperty(['available_rooms' => 1]);
        [$student] = $this->student();
        [$otherStudent] = $this->student();

        $first = $this->reservationFor($property, $student, [
            'check_in' => now()->addDays(10)->format('Y-m-d'),
            'check_out' => now()->addMonths(2)->format('Y-m-d'),
        ]);
        $second = $this->reservationFor($property, $otherStudent, [
            'check_in' => now()->addDays(20)->format('Y-m-d'),
            'check_out' => now()->addMonths(3)->format('Y-m-d'),
        ]);
        $adjacent = $this->reservationFor($property, $otherStudent, [
            'check_in' => now()->addMonths(2)->format('Y-m-d'),
            'check_out' => now()->addMonths(4)->format('Y-m-d'),
        ]);

        $this->actingAs($hostUser)
            ->patch(route('host.reservations.confirm', $first), ['host_response' => 'See you then.'])
            ->assertRedirect()
            ->assertSessionHas('status', 'Reservation confirmed.');

        $this->assertSame(AccommodationReservationStatus::Confirmed, $first->fresh()->status);
        $this->assertNotNull($first->fresh()->confirmed_at);
        $this->assertDatabaseHas('notifications', [
            'type' => AccommodationReservationConfirmedNotification::class,
            'notifiable_id' => $student->id,
        ]);

        // Overlapping the confirmed stay at capacity 1: revalidation refuses.
        $this->actingAs($hostUser)
            ->patch(route('host.reservations.confirm', $second))
            ->assertSessionHasErrors('check_in');

        $this->assertSame(AccommodationReservationStatus::Pending, $second->fresh()->status);

        // Checking in the day the first stay checks out does not overlap.
        $this->actingAs($hostUser)
            ->patch(route('host.reservations.confirm', $adjacent))
            ->assertSessionHas('status', 'Reservation confirmed.');

        $this->assertSame(AccommodationReservationStatus::Confirmed, $adjacent->fresh()->status);
    }

    public function test_capacity_allows_multiple_overlapping_confirmations_up_to_available_rooms(): void
    {
        [$hostUser, $property] = $this->acceptingProperty(['available_rooms' => 2]);
        [$student] = $this->student();
        [$otherStudent] = $this->student();

        $dates = [
            'check_in' => now()->addDays(10)->format('Y-m-d'),
            'check_out' => now()->addMonths(2)->format('Y-m-d'),
        ];

        $first = $this->reservationFor($property, $student, $dates);
        $second = $this->reservationFor($property, $otherStudent, $dates);

        $this->actingAs($hostUser)->patch(route('host.reservations.confirm', $first))->assertRedirect();
        $this->actingAs($hostUser)->patch(route('host.reservations.confirm', $second))->assertRedirect();

        $this->assertSame(AccommodationReservationStatus::Confirmed, $first->fresh()->status);
        $this->assertSame(AccommodationReservationStatus::Confirmed, $second->fresh()->status);
    }

    public function test_full_dates_are_rejected_at_request_time_and_duplicates_are_blocked(): void
    {
        [, $property] = $this->acceptingProperty(['available_rooms' => 1]);
        [$student] = $this->student();
        [$otherStudent] = $this->student();

        $this->reservationFor($property, $otherStudent, [
            'status' => AccommodationReservationStatus::Confirmed,
            'confirmed_at' => now(),
            'check_in' => now()->addDays(10)->format('Y-m-d'),
            'check_out' => now()->addMonths(2)->format('Y-m-d'),
        ]);

        $this->actingAs($student)
            ->post(route('student.accommodation-reservations.store', $property), $this->validPayload())
            ->assertSessionHasErrors('check_in');

        // Same student cannot stack an overlapping pending request on another property date range.
        [, $secondProperty] = $this->acceptingProperty();
        $this->actingAs($student)
            ->post(route('student.accommodation-reservations.store', $secondProperty), $this->validPayload())
            ->assertRedirect();

        $this->actingAs($student)
            ->post(route('student.accommodation-reservations.store', $secondProperty), $this->validPayload())
            ->assertSessionHasErrors('check_in');
    }

    public function test_host_can_decline_a_request_and_the_student_is_notified(): void
    {
        [$hostUser, $property] = $this->acceptingProperty();
        [$student] = $this->student();
        $reservation = $this->reservationFor($property, $student);

        $this->actingAs($hostUser)
            ->patch(route('host.reservations.decline', $reservation), ['host_response' => 'The room is taken that week.'])
            ->assertRedirect()
            ->assertSessionHas('status', 'Reservation declined.');

        $this->assertSame(AccommodationReservationStatus::Declined, $reservation->fresh()->status);
        $this->assertDatabaseHas('notifications', [
            'type' => AccommodationReservationDeclinedNotification::class,
            'notifiable_id' => $student->id,
        ]);

        $this->actingAs($hostUser)
            ->patch(route('host.reservations.confirm', $reservation))
            ->assertForbidden();
    }

    public function test_student_can_cancel_pending_and_future_confirmed_reservations(): void
    {
        [$hostUser, $property] = $this->acceptingProperty();
        [$student] = $this->student();

        $pending = $this->reservationFor($property, $student);
        $this->actingAs($student)
            ->patch(route('student.accommodation-reservations.cancel', $pending))
            ->assertRedirect()
            ->assertSessionHas('status', 'Reservation cancelled.');

        $this->assertSame(AccommodationReservationStatus::Cancelled, $pending->fresh()->status);
        $this->assertDatabaseHas('notifications', [
            'type' => AccommodationReservationCancelledNotification::class,
            'notifiable_id' => $hostUser->id,
        ]);

        $pastConfirmed = $this->reservationFor($property, $student, [
            'status' => AccommodationReservationStatus::Confirmed,
            'confirmed_at' => now()->subMonth(),
            'check_in' => now()->subDays(10)->format('Y-m-d'),
            'check_out' => now()->addMonths(1)->format('Y-m-d'),
        ]);

        $this->actingAs($student)
            ->patch(route('student.accommodation-reservations.cancel', $pastConfirmed))
            ->assertForbidden();

        $this->assertSame(AccommodationReservationStatus::Confirmed, $pastConfirmed->fresh()->status);
    }

    public function test_reservation_authorization_scopes_students_and_hosts(): void
    {
        [$hostUser, $property] = $this->acceptingProperty();
        [$student] = $this->student();
        [$otherStudent] = $this->student();
        [$otherHost] = $this->acceptingProperty();

        $reservation = $this->reservationFor($property, $student);

        $this->actingAs($otherStudent)
            ->get(route('student.accommodation-reservations.show', $reservation))
            ->assertNotFound();

        $this->actingAs($otherStudent)
            ->patch(route('student.accommodation-reservations.cancel', $reservation))
            ->assertNotFound();

        $this->actingAs($otherHost)
            ->get(route('host.reservations.show', $reservation))
            ->assertNotFound();

        $this->actingAs($otherHost)
            ->patch(route('host.reservations.confirm', $reservation))
            ->assertNotFound();

        $this->assertSame(AccommodationReservationStatus::Pending, $reservation->fresh()->status);
    }

    public function test_protected_eligibility_badge_is_platform_determined(): void
    {
        [, $eligible] = $this->acceptingProperty();

        $this->get(route('housing.show', $eligible))
            ->assertOk()
            ->assertSee('Eligible for protected reservations');

        [, $withoutAgreement] = $this->acceptingProperty(['protection_agreement_accepted_at' => null]);

        $this->get(route('housing.show', $withoutAgreement))
            ->assertOk()
            ->assertDontSee('Eligible for protected reservations');
    }

    public function test_host_reservation_pages_and_dashboard_count_pending_requests(): void
    {
        [$hostUser, $property] = $this->acceptingProperty();
        [$student] = $this->student();
        $reservation = $this->reservationFor($property, $student);

        $this->actingAs($hostUser)
            ->get(route('host.reservations.index'))
            ->assertOk()
            ->assertSee($student->name)
            ->assertSee($property->title);

        $this->actingAs($hostUser)
            ->get(route('host.dashboard'))
            ->assertOk()
            ->assertSee('Pending reservations');
    }

    /**
     * @return array<string, string>
     */
    private function validPayload(): array
    {
        return [
            'check_in' => now()->addDays(10)->format('Y-m-d'),
            'check_out' => now()->addMonths(2)->format('Y-m-d'),
            'guests' => 1,
        ];
    }

    /**
     * @return array{User, Property}
     */
    private function acceptingProperty(array $overrides = []): array
    {
        $hostUser = User::factory()->student()->verifiedHost()->create();
        $hostProfile = $hostUser->hostProfile()->first()
            ?? HostProfile::factory()->for($hostUser)->create();

        $property = Property::factory()->for($hostProfile)->create(array_merge([
            'status' => PropertyStatus::Published,
            'accepts_reservations' => true,
            'protection_agreement_accepted_at' => now(),
            'available_from' => now()->addDays(7)->format('Y-m-d'),
            'minimum_stay_months' => 1,
            'max_guests' => 2,
        ], $overrides));

        return [$hostUser, $property];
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

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function reservationFor(Property $property, User $student, array $attributes = []): AccommodationReservation
    {
        $profile = $student->studentProfile;

        return AccommodationReservation::factory()
            ->for($property)
            ->for($profile, 'studentProfile')
            ->for($student, 'user')
            ->create(array_merge([
                'check_in' => now()->addDays(10)->format('Y-m-d'),
                'check_out' => now()->addMonths(2)->format('Y-m-d'),
                'guests' => 1,
            ], $attributes));
    }
}
