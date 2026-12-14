<?php

namespace App\Actions\Admin;

use App\Enums\PropertyStatus;
use App\Models\Property;
use App\Models\User;

class ReviewProperty
{
    public function approve(Property $property, User $reviewer): Property
    {
        return $this->transition($property, $reviewer, PropertyStatus::Published, 'approved', [
            'published_at' => $property->published_at ?? now(),
            'closed_at' => null,
        ]);
    }

    public function reject(Property $property, User $reviewer, string $reason): Property
    {
        return $this->transition($property, $reviewer, PropertyStatus::Rejected, 'rejected', [
            'review_reason' => $reason,
        ]);
    }

    public function requestChanges(Property $property, User $reviewer, string $reason): Property
    {
        return $this->transition($property, $reviewer, PropertyStatus::ChangesRequested, 'changes_requested', [
            'review_reason' => $reason,
        ]);
    }

    public function suspend(Property $property, User $reviewer, ?string $reason = null): Property
    {
        return $this->transition($property, $reviewer, PropertyStatus::Suspended, 'suspended', [
            'review_reason' => $reason,
        ]);
    }

    public function reactivate(Property $property, User $reviewer): Property
    {
        return $this->transition($property, $reviewer, PropertyStatus::Published, 'reactivated', [
            'published_at' => $property->published_at ?? now(),
            'closed_at' => null,
            'review_reason' => null,
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function transition(Property $property, User $reviewer, PropertyStatus $toStatus, string $action, array $attributes = []): Property
    {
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
    }
}
