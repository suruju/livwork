<?php

namespace App\Http\Controllers\Employer;

use App\Actions\Employer\CloseVacancy;
use App\Actions\Employer\CreateVacancy;
use App\Actions\Employer\PublishVacancy;
use App\Actions\Employer\UpdateVacancy;
use App\Enums\AppointmentPaymentStatus;
use App\Enums\EmploymentType;
use App\Enums\ExperienceLevel;
use App\Enums\MeetingRequestStatus;
use App\Enums\SalaryPeriod;
use App\Enums\StudyLevel;
use App\Enums\VacancyStatus;
use App\Enums\WorkplaceType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Employer\SaveVacancyRequest;
use App\Models\Vacancy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VacancyController extends Controller
{
    public function index(Request $request): View
    {
        $company = $request->user()->companyOrCreate();

        $statusCounts = $company->vacancies()
            ->select('status')
            ->selectRaw('count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        return view('employer.vacancies.index', [
            'company' => $company,
            'vacancies' => $company->vacancies()
                ->withCount([
                    'applications',
                    'qualifiedJobMatches',
                    'jobMatches as shortlisted_job_matches_count' => fn ($query) => $query->shortlisted(),
                ])
                ->withExists([
                    'meetingRequest as schedule_requested' => fn ($query) => $query->whereIn('status', [
                        MeetingRequestStatus::Pending,
                        MeetingRequestStatus::Scheduled,
                    ]),
                    'appointmentPayments as meeting_scheduled' => fn ($query) => $query->where('status', AppointmentPaymentStatus::Paid),
                ])
                ->latest()
                ->latest('id')
                ->paginate(10),
            'activeCount' => $company->vacancies()->open()->count(),
            'draftCount' => (int) ($statusCounts[VacancyStatus::Draft->value] ?? 0),
            'closedCount' => (int) ($statusCounts[VacancyStatus::Closed->value] ?? 0),
        ]);
    }

    public function create(Request $request): View
    {
        return view('employer.vacancies.create', [
            'company' => $request->user()->companyOrCreate(),
            ...$this->options(),
        ]);
    }

    public function store(SaveVacancyRequest $request, CreateVacancy $createVacancy): RedirectResponse
    {
        $vacancy = $createVacancy->handle(
            $request->user()->companyOrCreate(),
            $request->validated(),
        );

        return to_route('employer.vacancies.edit', $vacancy)
            ->with('status', __('Vacancy saved as a draft.'));
    }

    public function edit(Request $request, Vacancy $vacancy): View
    {
        $this->ensureOwnership($request, $vacancy);

        return view('employer.vacancies.edit', [
            'vacancy' => $vacancy,
            'company' => $vacancy->company,
            ...$this->options(),
        ]);
    }

    public function update(SaveVacancyRequest $request, Vacancy $vacancy, UpdateVacancy $updateVacancy): RedirectResponse
    {
        $this->ensureOwnership($request, $vacancy);

        $updateVacancy->handle($vacancy, $request->validated());

        return back()->with('status', __('Vacancy updated.'));
    }

    public function publish(Request $request, Vacancy $vacancy, PublishVacancy $publishVacancy): RedirectResponse
    {
        $this->ensureOwnership($request, $vacancy);

        $publishVacancy->handle($vacancy);

        return back()->with('status', __('Vacancy published.'));
    }

    public function close(Request $request, Vacancy $vacancy, CloseVacancy $closeVacancy): RedirectResponse
    {
        $this->ensureOwnership($request, $vacancy);

        $closeVacancy->handle($vacancy);

        return back()->with('status', __('Vacancy closed.'));
    }

    public function destroy(Request $request, Vacancy $vacancy): RedirectResponse
    {
        $this->ensureOwnership($request, $vacancy);

        $vacancy->delete();

        return to_route('employer.vacancies.index')->with('status', __('Vacancy deleted.'));
    }

    private function ensureOwnership(Request $request, Vacancy $vacancy): void
    {
        $vacancy->loadMissing('company');

        abort_unless($vacancy->isOwnedBy($request->user()), 404);
    }

    /**
     * @return array<string, array<string, string>|array<int, string>>
     */
    private function options(): array
    {
        return [
            'employmentTypes' => EmploymentType::options(),
            'workplaceTypes' => WorkplaceType::options(),
            'salaryPeriods' => SalaryPeriod::options(),
            'experienceLevels' => ExperienceLevel::options(),
            'studyLevels' => StudyLevel::options(),
            'currencies' => config('livwork.currencies'),
        ];
    }
}
