<?php

namespace App\Actions\Host;

use App\Enums\PropertyStatus;
use App\Models\Property;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class SubmitPropertyForReview
{
    public function handle(Property $property, User $actor): Property
    {
        return DB::transaction(function () use ($property, $actor): Property {
            $fromStatus = $property->status;

            $property->update([
                'status' => PropertyStatus::PendingReview,
                'submitted_at' => now(),
                'reviewed_by' => null,
                'reviewed_at' => null,
                'review_reason' => null,
            ]);

            $property->submissionHistory()->create([
                'actor_id' => $actor->id,
                'action' => 'submitted',
                'from_status' => $fromStatus->value,
                'to_status' => PropertyStatus::PendingReview->value,
            ]);

            return $property->refresh();
        });
    }
}
