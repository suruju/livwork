<?php

namespace App\Http\Controllers;

use App\Enums\PropertyType;
use App\Enums\RoomType;
use App\Models\AccommodationReservation;
use App\Models\HousingInquiry;
use App\Models\Property;
use App\Services\Payments\AccommodationReservePricing;
use App\Services\Payments\FonepayGateway;
use App\Services\Payments\PayPalGateway;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PropertyBoardController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:80'],
            'property_type' => ['nullable', Rule::enum(PropertyType::class)],
            'room_type' => ['nullable', Rule::enum(RoomType::class)],
            'max_rent' => ['nullable', 'integer', 'min:0', 'max:100000'],
        ]);

        $properties = Property::query()
            ->with(['hostProfile.user', 'images'])
            ->withCount(['accommodationReservations as confirmed_reservations_count' => fn ($query) => $query
                ->where('status', 'confirmed')
                ->whereDate('check_out', '>=', now()->toDateString())])
            ->listed()
            ->search($filters['q'] ?? null)
            ->when($filters['city'] ?? null, fn ($query, string $city) => $query->where('city', 'like', '%'.$city.'%'))
            ->when($filters['property_type'] ?? null, fn ($query, string $type) => $query->where('property_type', $type))
            ->when($filters['room_type'] ?? null, fn ($query, string $type) => $query->where('room_type', $type))
            ->when($filters['max_rent'] ?? null, fn ($query, int $rent) => $query->where('monthly_rent', '<=', $rent))
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        return view('housing.index', [
            'properties' => $properties,
            'filters' => $filters,
            'propertyTypes' => PropertyType::options(),
            'roomTypes' => RoomType::options(),
        ]);
    }

    public function show(Request $request, Property $property, AccommodationReservePricing $pricing, PayPalGateway $payPal, FonepayGateway $fonepay): View
    {
        abort_unless($property->isListed(), 404);

        $property->load(['hostProfile.user', 'images']);
        $property->loadCount(['accommodationReservations as confirmed_reservations_count' => fn ($query) => $query
            ->where('status', 'confirmed')
            ->whereDate('check_out', '>=', now()->toDateString())]);

        $inquiry = null;
        $reservation = null;

        if ($request->user()?->isStudent()) {
            $inquiry = HousingInquiry::query()
                ->where('property_id', $property->id)
                ->whereHas('studentProfile', fn ($query) => $query->where('user_id', $request->user()->id))
                ->first();

            $reservation = AccommodationReservation::query()
                ->with('payment')
                ->where('property_id', $property->id)
                ->where('user_id', $request->user()->id)
                ->whereIn('status', ['pending', 'confirmed'])
                ->latest('id')
                ->first();
        }

        return view('housing.show', [
            'property' => $property,
            'inquiry' => $inquiry,
            'reservation' => $reservation,
            'protectionEnabled' => $pricing->enabled(),
            'protectionAmountLabel' => $pricing->amountLabel(),
            'protectionHostReleaseLabel' => $pricing->formatAmount(min($pricing->hostReleaseMinor(), $pricing->amountMinor())),
            'protectionRemainderLabel' => $pricing->formatAmount(max(0, $pricing->amountMinor() - min($pricing->hostReleaseMinor(), $pricing->amountMinor()))),
            'paypalConfigured' => $payPal->isConfigured(),
            'fonepayConfigured' => $fonepay->isConfigured(),
        ]);
    }
}
