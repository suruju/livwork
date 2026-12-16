<?php

namespace App\Actions\Admin;

use App\Enums\PropertyStatus;
use App\Models\Property;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReviewProperty
{
    public function approve(Property $property, User $reviewer): Property
    {
        return $this->transition($property, $reviewer, PropertyStatus::Published, 'approved', [
            'published_at' => $property->published_at ?? now(),
            'closed_at' => null,
        ], allowedFrom: [PropertyStatus::PendingReview]);
    }

    public function reject(Property $property, User $reviewer, string $reason): Property
    {
        return $this->transition($property, $reviewer, PropertyStatus::Rejected, 'rejected', [
            'review_reason' => $reason,
        ], allowedFrom: [PropertyStatus::PendingReview]);
    }

    public function requestChanges(Property $property, User $reviewer, string $reason): Property
    {
        return $this->transition($property, $reviewer, PropertyStatus::ChangesRequested, 'changes_requested', [
            'review_reason' => $reason,
        ], allowedFrom: [PropertyStatus::PendingReview]);
    }

    public function suspend(Property $property, User $reviewer, ?string $reason = null): Property
    {
        return $this->transition($property, $reviewer, PropertyStatus::Suspended, 'suspended', [
            'review_reason' => $reason,
        ], allowedFrom: [PropertyStatus::Published]);
    }

    public function reactivate(Property $property, User $reviewer): Property
    {
        return $this->transition($property, $reviewer, PropertyStatus::Published, 'reactivated', [
            'published_at' => $property->published_at ?? now(),
            'closed_at' => null,
            'review_reason' => null,
        ], allowedFrom: [PropertyStatus::Suspended]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  array<int, PropertyStatus>  $allowedFrom
     */
    private function transition(Property $property, User $reviewer, PropertyStatus $toStatus, string $action, array $attributes = [], array $allowedFrom = []): Property
    {
        // Server-side state guard: the Blade UI only offers actions valid
        // for the current status, but a direct request must not be able to
        // bypass the review workflow (e.g. approving a draft).
        if ($allowedFrom !== [] && ! in_array($property->status, $allowedFrom, true)) {
            throw ValidationException::withMessages([
                'property' => __('This listing cannot be ":action" from its current ":status" status.', [
                    'action' => $action,
                    'status' => $property->status->label(),
                ]),
            ]);
        }

        return DB::transaction(function () use ($property, $reviewer, $toStatus, $action, $attributes): Property {
            $fromStatus = $property->status;

            $property->update([
                ...$attributes,
                'status' => $toStatus,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
            ]);

            $property->submissionHistory()->create([
                'actor_id' => $reviewer->id,
                'action' => $action,
                'from_status' => $fromStatus->value,
                'to_status' => $toStatus->value,
                'reason' => $attributes['review_reason'] ?? null,
            ]);

            return $property->refresh();
        });
    }
}
