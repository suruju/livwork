<?php

namespace App\Http\Controllers\Host;

use App\Enums\AccommodationReservationStatus;
use App\Enums\HousingInquiryStatus;
use App\Enums\PropertyStatus;
use App\Http\Controllers\Controller;
use App\Models\AccommodationReservation;
use App\Models\HousingInquiry;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $hostProfile = $request->user()->hostProfileOrCreate();

        $statusCounts = $hostProfile->properties()
            ->select('status')
            ->selectRaw('count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $inquiryQuery = HousingInquiry::query()
            ->whereHas('property', fn ($query) => $query->where('host_profile_id', $hostProfile->id));

        $recentInquiries = $inquiryQuery
            ->with(['property', 'studentProfile.user'])
            ->latest()
            ->latest('id')
            ->take(3)
            ->get();

        $reservedInquiryKeys = AccommodationReservation::query()
            ->where('status', AccommodationReservationStatus::Confirmed->value)
            ->whereDate('check_out', '>=', now()->toDateString())
            ->whereIn('property_id', $recentInquiries->pluck('property_id'))
            ->whereIn('student_profile_id', $recentInquiries->pluck('student_profile_id'))
            ->get(['property_id', 'student_profile_id'])
            ->map(fn (AccommodationReservation $reservation): string => $reservation->property_id.'-'.$reservation->student_profile_id)
            ->all();

        return view('host.dashboard', [
            'hostProfile' => $hostProfile,
            'liveCount' => (int) ($statusCounts[PropertyStatus::Published->value] ?? 0),
            'draftCount' => (int) ($statusCounts[PropertyStatus::Draft->value] ?? 0),
            'totalCount' => (int) $statusCounts->sum(),
            'openInquiryCount' => (clone $inquiryQuery)
                ->whereIn('status', [
                    HousingInquiryStatus::Pending->value,
                    HousingInquiryStatus::Reviewing->value,
                ])
                ->count(),
            'pendingReservationCount' => AccommodationReservation::query()
                ->whereHas('property', fn ($query) => $query->where('host_profile_id', $hostProfile->id))
                ->where('status', AccommodationReservationStatus::Pending->value)
                ->count(),
            'recentInquiries' => $recentInquiries,
            'reservedInquiryKeys' => $reservedInquiryKeys,
            'recentProperties' => $hostProfile->properties()
                ->with(['images'])
                ->withCount(['accommodationReservations as confirmed_reservations_count' => fn ($query) => $query
                    ->where('status', AccommodationReservationStatus::Confirmed->value)
                    ->whereDate('check_out', '>=', now()->toDateString())])
                ->latest()
                ->latest('id')
                ->take(3)
                ->get(),
            'profileIncomplete' => blank($hostProfile->phone)
                || blank($hostProfile->city)
                || blank($hostProfile->country)
                || blank($hostProfile->bio)
                || empty($hostProfile->languages),
        ]);
    }
}
