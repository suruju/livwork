<?php

namespace App\Http\Controllers;

use App\Enums\EmploymentType;
use App\Enums\WorkplaceType;
use App\Models\JobMatch;
use App\Models\Vacancy;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class JobBoardController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:80'],
            'employment_type' => ['nullable', Rule::enum(EmploymentType::class)],
            'workplace_type' => ['nullable', Rule::enum(WorkplaceType::class)],
        ]);

        $vacancies = Vacancy::query()
            ->with('company')
            ->open()
            ->search($filters['q'] ?? null)
            ->when($filters['city'] ?? null, fn ($query, string $city) => $query->where('city', 'like', '%'.$city.'%'))
            ->when($filters['employment_type'] ?? null, fn ($query, string $type) => $query->where('employment_type', $type))
            ->when($filters['workplace_type'] ?? null, fn ($query, string $type) => $query->where('workplace_type', $type))
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        $profile = $request->user()?->isStudent() ? $request->user()->studentProfile : null;
        $jobMatches = collect();

        if ($profile) {
            $vacancyIds = $vacancies->getCollection()->pluck('id');

            if ($vacancyIds->isNotEmpty()) {
                $jobMatches = JobMatch::query()
                    ->forProfile($profile)
                    ->whereIn('vacancy_id', $vacancyIds)
                    ->get()
                    ->keyBy('vacancy_id');
            }
        }

        return view('jobs.index', [
            'vacancies' => $vacancies,
            'filters' => $filters,
            'employmentTypes' => EmploymentType::options(),
            'workplaceTypes' => WorkplaceType::options(),
            'jobMatches' => $jobMatches,
        ]);
    }

    public function show(Request $request, Vacancy $vacancy): View
    {
        abort_unless($vacancy->isOpen(), 404);

        $vacancy->load('company');

        $profile = $request->user()?->isStudent() ? $request->user()->studentProfile : null;

        $application = $profile
            ? $profile->applications()->where('vacancy_id', $vacancy->id)->first()
            : null;

        $jobMatch = $profile
            ? JobMatch::query()->forProfile($profile)->where('vacancy_id', $vacancy->id)->first()
            : null;

        return view('jobs.show', [
            'vacancy' => $vacancy,
            'application' => $application,
            'jobMatch' => $jobMatch,
        ]);
    }
}
