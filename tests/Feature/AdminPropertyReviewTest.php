<?php

namespace Tests\Feature;

use App\Enums\PropertyStatus;
use App\Enums\UserRole;
use App\Models\AdminRole;
use App\Models\HostProfile;
use App\Models\Property;
use App\Models\PropertyImage;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class AdminPropertyReviewTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
    }

    public function test_admin_cannot_approve_a_draft_listing_directly(): void
    {
        $host = User::factory()->student()->verifiedHost()->create();
        $hostProfile = $host->hostProfile()->first()
            ?? HostProfile::factory()->for($host)->create();
        $property = Property::factory()->for($hostProfile)->create([
            'status' => PropertyStatus::Draft,
        ]);
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $this->actingAs($admin)
            ->patch(route('admin.properties.approve', $property))
            ->assertSessionHasErrors('property');

        $this->assertSame(PropertyStatus::Draft, $property->fresh()->status);
    }

    public function test_admin_detail_shows_reservation_eligibility_commitment_and_completeness(): void
    {
        [, $property] = $this->submittedListing();

        $property->update([
            'accepts_reservations' => true,
            'protection_agreement_accepted_at' => now(),
            'cancellation_policy' => 'flexible',
        ]);

        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $this->actingAs($admin)
            ->get(route('admin.properties.show', $property))
            ->assertOk()
            ->assertSee('Reservation and protection')
            ->assertSee('Protected reservation eligible')
            ->assertSee('Owner commitment')
            ->assertSee('Listing completeness');
    }

    public function test_admin_can_review_the_pending_queue_and_approve_a_submission(): void
    {
        [$host, $property] = $this->submittedListing();
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $this->actingAs($admin)
            ->get(route('admin.properties.index'))
            ->assertOk()
            ->assertSee('Pending review')
            ->assertSee($property->title);

        $this->actingAs($admin)
            ->get(route('admin.properties.show', $property))
            ->assertOk()
            ->assertSee($property->title)
            ->assertSee('Approve and publish');

        $this->actingAs($admin)
            ->patch(route('admin.properties.approve', $property))
            ->assertRedirect()
            ->assertSessionHas('status', 'Property approved and published.');

        $property->refresh();
        $this->assertSame(PropertyStatus::Published, $property->status);
        $this->assertSame($admin->id, $property->reviewed_by);
        $this->assertNotNull($property->published_at);
        $this->assertDatabaseHas('property_submission_histories', [
            'property_id' => $property->id,
            'actor_id' => $admin->id,
            'action' => 'approved',
            'from_status' => 'pending_review',
            'to_status' => 'published',
        ]);

        $this->get(route('housing.show', $property))->assertOk();
    }

    public function test_admin_can_reject_with_a_reason_and_the_host_can_correct_and_resubmit(): void
    {
        [$host, $property] = $this->submittedListing();
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $this->actingAs($admin)
            ->patch(route('admin.properties.reject', $property))
            ->assertSessionHasErrors('reason');

        $this->actingAs($admin)
            ->patch(route('admin.properties.reject', $property), ['reason' => 'Photos are too dark to review.'])
            ->assertRedirect()
            ->assertSessionHas('status', 'Property rejected. The host can correct it and resubmit.');

        $property->refresh();
        $this->assertSame(PropertyStatus::Rejected, $property->status);
        $this->assertSame('Photos are too dark to review.', $property->review_reason);

        $this->actingAs($host)
            ->get(route('host.properties.edit', $property))
            ->assertOk()
            ->assertSee('Photos are too dark to review.')
            ->assertSee('Resubmit for review');

        $this->actingAs($host)
            ->patch(route('host.properties.submitReview', $property))
            ->assertRedirect()
            ->assertSessionHas('status', 'Listing submitted for review. An admin will check it before it appears publicly.');

        $this->assertSame(PropertyStatus::PendingReview, $property->fresh()->status);
        $this->assertSame(2, $property->submissionHistory()->where('action', 'submitted')->count());
    }

    public function test_admin_can_request_additional_information(): void
    {
        [$host, $property] = $this->submittedListing();
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $this->actingAs($admin)
            ->patch(route('admin.properties.requestChanges', $property), ['reason' => 'Please add the exact move-out day.'])
            ->assertRedirect()
            ->assertSessionHas('status', 'Changes requested from the host.');

        $property->refresh();
        $this->assertSame(PropertyStatus::ChangesRequested, $property->status);
        $this->assertSame('Please add the exact move-out day.', $property->review_reason);
    }

    public function test_admin_can_suspend_and_reactivate_a_published_listing(): void
    {
        [$host, $property] = $this->submittedListing();
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $this->actingAs($admin)
            ->patch(route('admin.properties.approve', $property))
            ->assertRedirect();

        $this->actingAs($admin)
            ->patch(route('admin.properties.suspend', $property), ['reason' => 'Misleading price.'])
            ->assertRedirect()
            ->assertSessionHas('status', 'Property suspended and removed from the public board.');

        $this->assertSame(PropertyStatus::Suspended, $property->fresh()->status);
        $this->get(route('housing.show', $property))->assertNotFound();

        $this->actingAs($admin)
            ->patch(route('admin.properties.reactivate', $property))
            ->assertRedirect()
            ->assertSessionHas('status', 'Property reactivated and published again.');

        $this->assertSame(PropertyStatus::Published, $property->fresh()->status);
        $this->get(route('housing.show', $property))->assertOk();
    }

    public function test_housing_review_is_segment_gated_for_restricted_staff(): void
    {
        [, $property] = $this->submittedListing();

        $billingStaff = $this->staffWithSegments(['billing' => 'manage']);

        $this->actingAs($billingStaff)
            ->get(route('admin.properties.index'))
            ->assertForbidden();

        $this->actingAs($billingStaff)
            ->patch(route('admin.properties.approve', $property))
            ->assertForbidden();

        $viewOnlyStaff = $this->staffWithSegments(['housing' => 'view']);

        $this->actingAs($viewOnlyStaff)
            ->get(route('admin.properties.index'))
            ->assertOk();

        $this->actingAs($viewOnlyStaff)
            ->patch(route('admin.properties.approve', $property))
            ->assertForbidden();

        $this->assertSame(PropertyStatus::PendingReview, $property->fresh()->status);
    }

    public function test_non_admin_cannot_access_housing_review(): void
    {
        [, $property] = $this->submittedListing();

        $this->actingAs($property->hostProfile->user)
            ->get(route('admin.properties.index'))
            ->assertForbidden();
    }

    /**
     * @return array{User, Property}
     */
    private function submittedListing(): array
    {
        $host = User::factory()->student()->verifiedHost()->create();
        $hostProfile = $host->hostProfile()->first()
            ?? HostProfile::factory()->for($host)->create();

        $property = Property::factory()->for($hostProfile)->create([
            'accommodation_category' => 'private_room_shared_property',
        ]);
        PropertyImage::factory()->for($property)->create(['sort_order' => 1]);

        $this->actingAs($host)
            ->patch(route('host.properties.submitReview', $property))
            ->assertRedirect();

        return [$host, $property->fresh()];
    }

    /**
     * @param  array<string, string>  $segments
     */
    private function staffWithSegments(array $segments): User
    {
        $role = AdminRole::factory()->create(['segments' => $segments]);

        return User::factory()->admin()->create(['staff_role_id' => $role->id]);
    }
}
