<?php

namespace App\Actions\Host;

use App\Enums\PropertyStatus;
use App\Models\Property;

class CloseProperty
{
    public function handle(Property $property): Property
    {
        $property->update([
            'status' => PropertyStatus::Closed,
            'closed_at' => now(),
        ]);

        return $property->refresh();
    }
}
