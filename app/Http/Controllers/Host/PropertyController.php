<?php

namespace App\Http\Controllers\Host;

use App\Actions\Host\CloseProperty;
use App\Actions\Host\CreateProperty;
use App\Actions\Host\DeleteProperty;
use App\Actions\Host\SubmitPropertyForReview;
use App\Actions\Host\UpdateProperty;
use App\Actions\Host\UploadPropertyImages;
use App\Enums\AccommodationCategory;
use App\Enums\AccommodationReservationStatus;
use App\Enums\CancellationPolicy;
use App\Enums\FurnishingStatus;
use App\Enums\PropertyStatus;
use App\Enums\PropertyType;
use App\Enums\RoomType;
use App\Enums\SpaceArrangement;
use App\Http\Controllers\Controller;
use App\Http\Requests\Host\SavePropertyRequest;
use App\Models\Property;
use App\Services\Housing\ListingCompleteness;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
                ->withCount([
                    'images',
                    'accommodationReservations as confirmed_reservations_count' => fn ($query) => $query
                        ->where('status', AccommodationReservationStatus::Confirmed->value)
                        ->whereDate('check_out', '>=', now()->toDateString()),
                ])
                ->latest()
                ->latest('id')
                ->paginate(10),
            'activeCount' => (int) ($statusCounts[PropertyStatus::Published->value] ?? 0),
            'draftCount' => (int) ($statusCounts[PropertyStatus::Draft->value] ?? 0),
            'closedCount' => (int) ($statusCounts[PropertyStatus::Closed->value] ?? 0),
            'pendingCount' => (int) ($statusCounts[PropertyStatus::PendingReview->value] ?? 0),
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
        $property = DB::transaction(function () use ($request, $createProperty, $uploadImages): Property {
            $created = $createProperty->handle(
                $request->user()->hostProfileOrCreate(),
                $request->safe()->except(['photos', 'protection_agreement']),
            );

            if ($request->hasFile('photos')) {
                $uploadImages->handle($created, $request->file('photos'));
            }

            return $created;
        });

        return to_route('host.properties.edit', $property)
            ->with('status', __('Property saved as a draft.'));
    }

    public function edit(Request $request, Property $property, ListingCompleteness $completeness): View
    {
        $this->ensureOwnership($request, $property);

        $property->load(['images']);

        return view('host.properties.edit', [
            'property' => $property,
            'hostProfile' => $property->hostProfile,
            'completenessMissing' => $completeness->missing($property),
            ...$this->options(),
        ]);
    }

    public function update(SavePropertyRequest $request, Property $property, UpdateProperty $updateProperty): RedirectResponse
    {
        $this->ensureOwnership($request, $property);

        $updateProperty->handle($property, $request->safe()->except(['photos', 'protection_agreement']), $request->user());

        return back()->with('status', __('Property updated.'));
    }

    public function submitReview(
        Request $request,
        Property $property,
        SubmitPropertyForReview $submitForReview,
        ListingCompleteness $completeness,
    ): RedirectResponse {
        $this->ensureOwnership($request, $property);

        abort_unless(in_array($property->status, [
            PropertyStatus::Draft,
            PropertyStatus::Rejected,
            PropertyStatus::ChangesRequested,
            PropertyStatus::Closed,
        ], true), 403);

        $property->loadMissing('images');
        $missing = $completeness->missing($property);

        if ($missing !== []) {
            return back()->withErrors([
                'completeness' => __('Please add the missing information before submitting: :items.', [
                    'items' => implode(', ', $missing),
                ]),
            ]);
        }

        $submitForReview->handle($property, $request->user());

        return back()->with('status', __('Listing submitted for review. An admin will check it before it appears publicly.'));
    }

    public function preview(Request $request, Property $property): View
    {
        $this->ensureOwnership($request, $property);

        return view('housing.show', [
            'property' => $property->load(['hostProfile.user', 'images']),
            'inquiry' => null,
            'preview' => true,
        ]);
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
            'categories' => AccommodationCategory::options(),
            'furnishingStatuses' => FurnishingStatus::options(),
            'arrangements' => SpaceArrangement::options(),
            'cancellationPolicies' => CancellationPolicy::options(),
            'currencies' => config('livwork.currencies'),
            'amenities' => config('livwork.property_amenities'),
            'amenityGroups' => config('livwork.property_amenity_groups'),
            'safetyFeatures' => config('livwork.property_safety_features'),
            'policyOptions' => config('livwork.property_policy_options'),
        ];
    }
}
