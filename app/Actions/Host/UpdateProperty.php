<?php

namespace App\Actions\Host;

use App\Models\Property;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class UpdateProperty
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(Property $property, array $data, ?User $actor = null): Property
    {
        return DB::transaction(function () use ($property, $data, $actor): Property {
            $property->update($data);

            // Content edits are recorded in the submission history so the
            // admin review trail shows when a listing was last modified
            // (status transitions remain the submitted/review actions).
            if ($actor !== null) {
                $property->submissionHistory()->create([
                    'actor_id' => $actor->id,
                    'action' => 'edited',
                    'from_status' => $property->status->value,
                    'to_status' => $property->status->value,
                ]);
            }

            return $property->refresh();
        });
    }
}
