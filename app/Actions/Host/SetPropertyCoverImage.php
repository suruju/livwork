<?php

namespace App\Actions\Host;

use App\Models\Property;
use App\Models\PropertyImage;
use Illuminate\Support\Facades\DB;

class SetPropertyCoverImage
{
    /**
     * The cover is always the first photo (lowest sort_order), so setting a
     * cover reorders the gallery with the chosen image first.
     */
    public function handle(Property $property, PropertyImage $image): void
    {
        DB::transaction(function () use ($property, $image): void {
            $images = $property->images()->whereKeyNot($image->id)->orderBy('sort_order')->orderBy('id')->get();

            $image->update(['sort_order' => 1]);

            $sortOrder = 2;

            foreach ($images as $other) {
                $other->update(['sort_order' => $sortOrder++]);
            }
        });
    }
}
