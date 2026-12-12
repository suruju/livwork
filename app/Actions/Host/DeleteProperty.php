<?php

namespace App\Actions\Host;

use App\Models\Property;
use Illuminate\Support\Facades\Storage;

class DeleteProperty
{
    public function handle(Property $property): void
    {
        $property->loadMissing('images');

        foreach ($property->images as $image) {
            Storage::disk('public')->delete($image->path);
        }

        $property->delete();
    }
}
