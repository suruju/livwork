<?php

namespace App\Http\Controllers\Student;

use App\Actions\Student\CalculateProfileCompleteness;
use App\Enums\ApplicationStatus;
use App\Enums\HousingInquiryStatus;
use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\AppointmentPayment;
use App\Models\HousingInquiry;
use App\Models\JobMatch;
use App\Notifications\MeetingAppointmentRequestedNotification;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, CalculateProfileCompleteness $calculateCompleteness): View
    {
        $profile = $request->user()
            ->studentProfile()
            ->with(['experiences', 'educations', 'skills'])
            ->first();

        $applications = Application::query()
            ->with(['vacancy.company'])
            ->whereHas('studentProfile', fn ($query) => $query->where('user_id', $request->user()->id));

        $housingInquiries = HousingInquiry::query()
            ->with(['property.images', 'property.hostProfile.user'])
            ->whereHas('studentProfile', fn ($query) => $query->where('user_id', $request->user()->id));

        $matchQuery = $profile
            ? JobMatch::query()->forProfile($profile)
            : JobMatch::query()->whereRaw('1 = 0');

        $matchQuery
            ->whereHas('vacancy', fn ($query) => $query->open())
            ->recommended();

        $matchCount = (clone $matchQuery)->count();

        $topMatches = $matchQuery
            ->with(['vacancy.company'])
            ->orderByDesc('score')
            ->orderByDesc('id')
            ->limit((int) config('livwork.matching.dashboard_limit', 3))
            ->get();

        return view('student.dashboard', [
            'profile' => $profile,
            'completeness' => $calculateCompleteness->handle($profile),
            'applicationCount' => (clone $applications)->count(),
            'activeApplicationCount' => (clone $applications)
                ->whereIn('status', [
                    ApplicationStatus::Submitted->value,
                    ApplicationStatus::Reviewed->value,
                    ApplicationStatus::Shortlisted->value,
                ])
                ->count(),
            'recentApplications' => $applications
                ->latest()
                ->latest('id')
                ->limit(4)
                ->get(),
            'inquiryCount' => (clone $housingInquiries)->count(),
            'activeInquiryCount' => (clone $housingInquiries)
                ->whereIn('status', [
                    HousingInquiryStatus::Pending->value,
                    HousingInquiryStatus::Reviewing->value,
                    HousingInquiryStatus::Accepted->value,
                ])
                ->count(),
            'recentInquiries' => $housingInquiries
                ->latest()
                ->latest('id')
                ->limit(3)
                ->get(),
            'matchCount' => $matchCount,
            'topMatches' => $topMatches,
            'pendingAppointmentCount' => $request->user()
                ->unreadNotifications()
                ->where('type', MeetingAppointmentRequestedNotification::class)
                ->count(),
            'scheduledAppointmentCount' => AppointmentPayment::query()
                ->where('user_id', $request->user()->id)
                ->scheduled()
                ->count(),
        ]);
    }
}
