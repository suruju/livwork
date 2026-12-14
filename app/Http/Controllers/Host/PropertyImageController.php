<?php

namespace App\Http\Controllers\Host;

use App\Actions\Host\SetPropertyCoverImage;
use App\Actions\Host\UploadPropertyImages;
use App\Http\Controllers\Controller;
use App\Http\Requests\Host\StorePropertyImageRequest;
use App\Models\Property;
use App\Models\PropertyImage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PropertyImageController extends Controller
{
    public function store(
        StorePropertyImageRequest $request,
        Property $property,
        UploadPropertyImages $uploadImages,
    ): RedirectResponse {
        $this->ensureOwnership($request, $property);

        $uploadImages->handle($property, $request->file('photos'));

        return back()->with('status', __('Property photos added.'));
    }

    public function setCover(Request $request, Property $property, PropertyImage $image, SetPropertyCoverImage $setCover): RedirectResponse
    {
        $this->ensureOwnership($request, $property);

        abort_unless($image->property_id === $property->id, 404);

        $setCover->handle($property, $image);

        return back()->with('status', __('Property cover photo updated.'));
    }

    public function destroy(Request $request, Property $property, PropertyImage $image): RedirectResponse
    {
        $this->ensureOwnership($request, $property);

        abort_unless($image->property_id === $property->id, 404);

        Storage::disk('public')->delete($image->path);
        $image->delete();

        return back()->with('status', __('Property photo removed.'));
    }

    private function ensureOwnership(Request $request, Property $property): void
    {
        $property->loadMissing('hostProfile');

        abort_unless($property->isOwnedBy($request->user()), 404);
    }
}
