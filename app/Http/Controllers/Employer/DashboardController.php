<?php

namespace App\Http\Controllers\Employer;

use App\Enums\ApplicationStatus;
use App\Enums\AppointmentPaymentStatus;
use App\Enums\MeetingRequestStatus;
use App\Enums\VacancyStatus;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $company = $request->user()->companyOrCreate();

        $statusCounts = $company->vacancies()
            ->select('status')
            ->selectRaw('count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        return view('employer.dashboard', [
            'company' => $company,
            'activeCount' => $company->vacancies()->open()->count(),
            'draftCount' => (int) ($statusCounts[VacancyStatus::Draft->value] ?? 0),
            'totalCount' => $company->vacancies()->count(),
            'applicationCount' => $company->applications()->count(),
            'newApplicationCount' => $company->applications()
                ->where('applications.status', ApplicationStatus::Submitted)
                ->count(),
            'recentVacancies' => $company->vacancies()
                ->withCount(['qualifiedJobMatches', 'applications'])
                ->withExists([
                    'meetingRequest as schedule_requested' => fn ($query) => $query->whereIn('status', [
                        MeetingRequestStatus::Pending,
                        MeetingRequestStatus::Scheduled,
                    ]),
                    'appointmentPayments as meeting_scheduled' => fn ($query) => $query->where('status', AppointmentPaymentStatus::Paid),
                ])
                ->latest()
                ->latest('id')
                ->limit(5)
                ->get(),
            'recentApplications' => $company->applications()
                ->whereHas('vacancy', fn ($query) => $query->whereHas('candidateUnlock', fn ($unlockQuery) => $unlockQuery->paid()))
                ->with(['vacancy', 'studentProfile.user'])
                ->latest()
                ->latest('id')
                ->limit(4)
                ->get(),
        ]);
    }
}
