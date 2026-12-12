<?php

namespace App\Actions\Host;

use App\Models\Property;
use Illuminate\Http\UploadedFile;

class UploadPropertyImages
{
    /**
     * @param  array<int, UploadedFile>  $photos
     */
    public function handle(Property $property, array $photos): void
    {
        $sortOrder = (int) $property->images()->max('sort_order');

        foreach ($photos as $photo) {
            $path = $photo->store('property-images/'.$property->id, 'public');

            $property->images()->create([
                'path' => $path,
                'sort_order' => ++$sortOrder,
            ]);
        }
    }
}
