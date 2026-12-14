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
            'recentInquiries' => $inquiryQuery
                ->with(['property', 'studentProfile.user'])
                ->latest()
                ->latest('id')
                ->take(3)
                ->get(),
            'recentProperties' => $hostProfile->properties()
                ->with(['images'])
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
