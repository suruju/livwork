<?php

namespace App\Actions\Host;

use App\Enums\PropertyStatus;
use App\Models\Property;

class PublishProperty
{
    public function handle(Property $property): Property
    {
        $property->update([
            'status' => PropertyStatus::Published,
            'published_at' => $property->published_at ?? now(),
            'closed_at' => null,
        ]);

        return $property->refresh();
    }
}
