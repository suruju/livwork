<?php

namespace App\Http\Controllers\Host;

use App\Actions\Host\CloseProperty;
use App\Actions\Host\CreateProperty;
use App\Actions\Host\DeleteProperty;
use App\Actions\Host\PublishProperty;
use App\Actions\Host\UpdateProperty;
use App\Actions\Host\UploadPropertyImages;
use App\Enums\PropertyStatus;
use App\Enums\PropertyType;
use App\Enums\RoomType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Host\SavePropertyRequest;
use App\Models\Property;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PropertyController extends Controller
{
    public function index(Request $request): View
    {
        $hostProfile = $request->user()->hostProfileOrCreate();

        $statusCounts = $hostProfile->properties()
            ->select('status')
            ->selectRaw('count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        return view('host.properties.index', [
            'hostProfile' => $hostProfile,
            'properties' => $hostProfile->properties()
                ->withCount('images')
                ->latest()
                ->latest('id')
                ->paginate(10),
            'activeCount' => (int) ($statusCounts[PropertyStatus::Published->value] ?? 0),
            'draftCount' => (int) ($statusCounts[PropertyStatus::Draft->value] ?? 0),
            'closedCount' => (int) ($statusCounts[PropertyStatus::Closed->value] ?? 0),
        ]);
    }

    public function create(Request $request): View
    {
        return view('host.properties.create', [
            'hostProfile' => $request->user()->hostProfileOrCreate(),
            ...$this->options(),
        ]);
    }

    public function store(
        SavePropertyRequest $request,
        CreateProperty $createProperty,
        UploadPropertyImages $uploadImages,
    ): RedirectResponse {
        $property = $createProperty->handle(
            $request->user()->hostProfileOrCreate(),
            $request->safe()->except('photos'),
        );

        if ($request->hasFile('photos')) {
            $uploadImages->handle($property, $request->file('photos'));
        }

        return to_route('host.properties.edit', $property)
            ->with('status', __('Property saved as a draft.'));
    }

    public function edit(Request $request, Property $property): View
    {
        $this->ensureOwnership($request, $property);

        return view('host.properties.edit', [
            'property' => $property->load(['images']),
            'hostProfile' => $property->hostProfile,
            ...$this->options(),
        ]);
    }

    public function update(SavePropertyRequest $request, Property $property, UpdateProperty $updateProperty): RedirectResponse
    {
        $this->ensureOwnership($request, $property);

        $updateProperty->handle($property, $request->safe()->except('photos'));

        return back()->with('status', __('Property updated.'));
    }

    public function publish(Request $request, Property $property, PublishProperty $publishProperty): RedirectResponse
    {
        $this->ensureOwnership($request, $property);

        $publishProperty->handle($property);

        return back()->with('status', __('Property published.'));
    }

    public function close(Request $request, Property $property, CloseProperty $closeProperty): RedirectResponse
    {
        $this->ensureOwnership($request, $property);

        $closeProperty->handle($property);

        return back()->with('status', __('Property closed.'));
    }

    public function destroy(Request $request, Property $property, DeleteProperty $deleteProperty): RedirectResponse
    {
        $this->ensureOwnership($request, $property);

        $deleteProperty->handle($property);

        return to_route('host.properties.index')->with('status', __('Property deleted.'));
    }

    private function ensureOwnership(Request $request, Property $property): void
    {
        $property->loadMissing('hostProfile');

        abort_unless($property->isOwnedBy($request->user()), 404);
    }

    /**
     * @return array<string, mixed>
     */
    private function options(): array
    {
        return [
            'propertyTypes' => PropertyType::options(),
            'roomTypes' => RoomType::options(),
            'currencies' => config('livwork.currencies'),
            'amenities' => config('livwork.property_amenities'),
        ];
    }
}
