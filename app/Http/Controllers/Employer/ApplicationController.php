<?php

namespace App\Http\Controllers\Employer;

use App\Actions\Employer\UpdateApplicationStatus;
use App\Enums\ApplicationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Employer\UpdateApplicationStatusRequest;
use App\Models\Application;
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
    public function index(Request $request, Vacancy $vacancy, CandidateUnlockPricing $pricing): View
    {
        $vacancy->loadMissing('company');

        abort_unless($vacancy->isOwnedBy($request->user()), 404);

        $statusCounts = $vacancy->applications()
            ->select('status')
            ->selectRaw('count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $isUnlocked = $vacancy->hasPaidRecordAccess();

        return view('employer.applications.index', [
            'vacancy' => $vacancy,
            'applications' => $isUnlocked
                ? $vacancy->applications()
                    ->with(['studentProfile.user'])
                    ->latest()
                    ->latest('id')
                    ->paginate(10)
                : null,
            'newCount' => (int) ($statusCounts[ApplicationStatus::Submitted->value] ?? 0),
            'shortlistedCount' => (int) ($statusCounts[ApplicationStatus::Shortlisted->value] ?? 0),
            'totalCount' => $vacancy->applications()->count(),
            'isUnlocked' => $isUnlocked,
            'canUnlock' => $vacancy->isOpen(),
            'priceLabel' => $pricing->priceLabel(),
        ]);
    }

    public function show(Request $request, Application $application): View
    {
        $this->ensureOwnership($request, $application);
        $this->ensurePaidRecordAccess($application);

        $application->load([
            'vacancy.company',
            'studentProfile.user',
            'studentProfile.experiences',
            'studentProfile.educations',
            'studentProfile.skills',
        ]);

        return view('employer.applications.show', [
            'application' => $application,
            'statuses' => ApplicationStatus::employerOptions(),
        ]);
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
}
