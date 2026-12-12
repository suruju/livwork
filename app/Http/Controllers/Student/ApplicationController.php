<?php

namespace App\Http\Controllers\Student;

use App\Actions\Student\SubmitApplication;
use App\Actions\Student\WithdrawApplication;
use App\Http\Controllers\Controller;
use App\Http\Requests\Student\StoreApplicationRequest;
use App\Models\Application;
use App\Models\Vacancy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ApplicationController extends Controller
{
    public function index(Request $request): View
    {
        $applications = Application::query()
            ->with(['vacancy.company'])
            ->whereHas('studentProfile', fn ($query) => $query->where('user_id', $request->user()->id))
            ->latest()
            ->latest('id')
            ->paginate(10);

        return view('student.applications.index', [
            'applications' => $applications,
        ]);
    }

    public function show(Request $request, Application $application): View
    {
        $this->ensureOwnership($request, $application);

        $application->load(['vacancy.company']);

        return view('student.applications.show', [
            'application' => $application,
        ]);
    }

    public function store(StoreApplicationRequest $request, Vacancy $vacancy, SubmitApplication $submitApplication): RedirectResponse
    {
        abort_unless($vacancy->isOpen(), 404);

        $application = $submitApplication->handle(
            $request->user()->studentProfileOrCreate(),
            $vacancy,
            $request->validated('cover_letter'),
        );

        $message = $application->wasRecentlyCreated
            ? __('Application submitted.')
            : __('You have already applied to this role.');

        return to_route('student.applications.show', $application)
            ->with('status', $message);
    }

    public function withdraw(Request $request, Application $application, WithdrawApplication $withdrawApplication): RedirectResponse
    {
        $this->ensureOwnership($request, $application);

        abort_unless($application->isWithdrawable(), 403);

        $withdrawApplication->handle($application);

        return back()->with('status', __('Application withdrawn.'));
    }

    private function ensureOwnership(Request $request, Application $application): void
    {
        $application->loadMissing('studentProfile');

        abort_unless($application->isOwnedByStudent($request->user()), 404);
    }
}
