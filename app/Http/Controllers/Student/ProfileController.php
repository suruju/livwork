<?php

namespace App\Http\Controllers\Student;

use App\Actions\Student\CalculateProfileCompleteness;
use App\Actions\Student\UpdateStudentProfile;
use App\Enums\StudyLevel;
use App\Http\Controllers\Controller;
use App\Http\Requests\Student\UpdateStudentProfileRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request, CalculateProfileCompleteness $calculateCompleteness): View
    {
        $profile = $request->user()
            ->studentProfileOrCreate()
            ->load(['user', 'experiences', 'educations', 'skills']);

        return view('student.profile.edit', [
            'profile' => $profile,
            'completeness' => $calculateCompleteness->handle($profile),
            'currencies' => config('livwork.currencies'),
            'studyLevels' => StudyLevel::options(),
        ]);
    }

    public function update(UpdateStudentProfileRequest $request, UpdateStudentProfile $updateProfile): RedirectResponse
    {
        $profile = $request->user()->studentProfileOrCreate();

        $updateProfile->handle($profile, $request->validated());

        return to_route('student.profile.edit')->with('status', __('Profile saved.'));
    }
}
