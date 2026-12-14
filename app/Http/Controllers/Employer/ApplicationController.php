<?php

namespace App\Http\Controllers\Employer;

use App\Actions\Employer\SelectVacancyPreviewApplicant;
use App\Actions\Employer\ToggleCandidateShortlist;
use App\Actions\Employer\UpdateApplicationStatus;
use App\Enums\ApplicationStatus;
use App\Enums\AppointmentPaymentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Employer\UpdateApplicationStatusRequest;
use App\Models\Application;
use App\Models\AppointmentPayment;
use App\Models\Vacancy;
use App\Services\CandidateAccess\CandidateUnlockPricing;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ApplicationController extends Controller
{
    public function index(Request $request, Vacancy $vacancy, CandidateUnlockPricing $pricing, SelectVacancyPreviewApplicant $selectPreview): View
    {
        $vacancy->loadMissing('company');

        abort_unless($vacancy->isOwnedBy($request->user()), 404);

        $statusCounts = $vacancy->applications()
            ->select('status')
            ->selectRaw('count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $isUnlocked = $vacancy->hasPaidRecordAccess();
        $isOpen = $vacancy->isOpen();
        $applicantFreePreviewLimit = $pricing->applicantFreePreviewLimit();
        $previewApplications = $isOpen ? $selectPreview->handle($vacancy, $applicantFreePreviewLimit) : collect();
        $previewProfileIds = $previewApplications->pluck('student_profile_id')
            ->map(fn (mixed $id): int => (int) $id)
            ->all();
        $totalCount = $vacancy->applications()->count();

        return view('employer.applications.index', [
            'vacancy' => $vacancy,
            'applications' => ($isUnlocked || $previewApplications->isNotEmpty())
                ? $vacancy->applications()
                    ->with(['studentProfile.user'])
                    ->latest()
                    ->latest('id')
                    ->paginate(10)
                : null,
            'newCount' => (int) ($statusCounts[ApplicationStatus::Submitted->value] ?? 0),
            'shortlistedCount' => (int) ($statusCounts[ApplicationStatus::Shortlisted->value] ?? 0),
            'totalCount' => $totalCount,
            'isUnlocked' => $isUnlocked,
            'canUnlock' => $vacancy->isOpen(),
            'priceLabel' => $pricing->priceLabel(),
            'previewProfileIds' => $previewProfileIds,
            'applicantFreePreviewLimit' => $applicantFreePreviewLimit,
            'remainingLockedCount' => max(0, $totalCount - count($previewProfileIds)),
        ]);
    }

    public function show(Request $request, Application $application, CandidateUnlockPricing $pricing, SelectVacancyPreviewApplicant $selectPreview): View
    {
        $this->ensureOwnership($request, $application);
        $this->ensureApplicantPreviewsSelected($application, $pricing, $selectPreview);
        $this->ensureApplicantAccess($application);

        $application->load([
            'vacancy.company',
            'studentProfile.user',
            'studentProfile.experiences',
            'studentProfile.educations',
            'studentProfile.skills',
        ]);

        $match = $application->vacancy->jobMatches()
            ->where('student_profile_id', $application->student_profile_id)
            ->first();

        return view('employer.applications.show', [
            'application' => $application,
            'statuses' => ApplicationStatus::employerOptions(),
            'isPreviewOnly' => ! $application->vacancy->hasPaidRecordAccess(),
            'match' => $match,
            'isShortlisted' => $match?->isShortlisted() ?? false,
            'shortlistRemovalLocked' => $match !== null && $match->hasCompletedAppointmentPayment(),
        ]);
    }

    public function toggleShortlist(
        Request $request,
        Application $application,
        ToggleCandidateShortlist $toggleCandidateShortlist,
        CandidateUnlockPricing $pricing,
        SelectVacancyPreviewApplicant $selectPreview,
    ): RedirectResponse {
        $this->ensureOwnership($request, $application);

        $application->loadMissing('vacancy');
        $this->ensureApplicantPreviewsSelected($application, $pricing, $selectPreview);

        abort_unless($application->vacancy->isOpen(), 403);
        abort_if($application->status === ApplicationStatus::Withdrawn, 403);
        abort_unless($this->canAccessApplicant($application), 404);

        $match = $application->vacancy->jobMatches()->firstOrCreate(
            ['student_profile_id' => $application->student_profile_id],
            ['score' => 0, 'breakdown' => [], 'calculated_at' => now()],
        );

        $isShortlisted = $toggleCandidateShortlist->handle($match);

        return back()->with(
            'status',
            $isShortlisted
                ? __('Candidate shortlisted.')
                : __('Candidate removed from the shortlist.'),
        );
    }

    public function updateStatus(
        UpdateApplicationStatusRequest $request,
        Application $application,
        UpdateApplicationStatus $updateApplicationStatus,
    ): RedirectResponse {
        $this->ensureOwnership($request, $application);
        $this->ensurePaidRecordAccess($application);

        abort_if($application->status === ApplicationStatus::Withdrawn, 403);

        $updateApplicationStatus->handle(
            $application,
            ApplicationStatus::from($request->validated('status')),
        );

        return back()->with('status', __('Application status updated.'));
    }

    public function resume(Request $request, Application $application): Response
    {
        $this->ensureOwnership($request, $application);
        $this->ensurePaidRecordAccess($application);

        $profile = $application->studentProfile->load(['user', 'experiences', 'educations', 'skills']);
        $user = $profile->user;

        $filename = 'LivWork-resume-'.Str::slug($user->name).'.pdf';

        return Pdf::loadView('student.resume.pdf', [
            'profile' => $profile,
            'user' => $user,
            'showContact' => false,
        ])->setPaper('a4')
            ->download($filename);
    }

    public function uploadedResume(Request $request, Application $application): StreamedResponse
    {
        $this->ensureOwnership($request, $application);
        $this->ensurePaidRecordAccess($application);

        $profile = $application->studentProfile;

        abort_unless($profile->resume_path, 404);

        return Storage::disk('local')->download(
            $profile->resume_path,
            $profile->resume_original_name ?? 'resume.pdf',
        );
    }

    private function ensureOwnership(Request $request, Application $application): void
    {
        $application->loadMissing('vacancy.company');

        abort_unless($application->isOwnedByEmployer($request->user()), 404);
    }

    private function ensurePaidRecordAccess(Application $application): void
    {
        $application->loadMissing('vacancy');

        abort_unless($application->vacancy->hasPaidRecordAccess(), 403);
    }

    private function ensureApplicantAccess(Application $application): void
    {
        abort_unless($this->canAccessApplicant($application), 403);
    }

    private function ensureApplicantPreviewsSelected(Application $application, CandidateUnlockPricing $pricing, SelectVacancyPreviewApplicant $selectPreview): void
    {
        $application->loadMissing('vacancy');

        if ($application->vacancy->isOpen()) {
            $selectPreview->handle($application->vacancy, $pricing->applicantFreePreviewLimit());
            $application->unsetRelation('vacancy');
        }
    }

    private function canAccessApplicant(Application $application): bool
    {
        $application->loadMissing('vacancy');

        $vacancy = $application->vacancy;

        if ($vacancy->hasPaidRecordAccess()) {
            return true;
        }

        if ($vacancy->isOpen() && in_array((int) $application->student_profile_id, $vacancy->previewApplicantProfileIds(), true)) {
            return true;
        }

        return AppointmentPayment::query()
            ->where('vacancy_id', $vacancy->id)
            ->where('student_profile_id', $application->student_profile_id)
            ->whereIn('status', [
                AppointmentPaymentStatus::Paid,
                AppointmentPaymentStatus::RefundedPartial,
                AppointmentPaymentStatus::Forfeited,
            ])
            ->exists();
    }
}
