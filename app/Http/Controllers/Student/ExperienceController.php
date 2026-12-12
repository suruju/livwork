<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Http\Requests\Student\SaveStudentExperienceRequest;
use App\Models\StudentExperience;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ExperienceController extends Controller
{
    public function store(SaveStudentExperienceRequest $request): RedirectResponse
    {
        $profile = $request->user()->studentProfileOrCreate();
        $data = $this->attributes($request);

        $profile->experiences()->create([
            ...$data,
            'sort_order' => ((int) $profile->experiences()->max('sort_order')) + 1,
        ]);

        return back()->with('status', __('Experience added.'));
    }

    public function update(SaveStudentExperienceRequest $request, StudentExperience $experience): RedirectResponse
    {
        $this->ensureOwnership($request, $experience);

        $experience->update($this->attributes($request));

        return back()->with('status', __('Experience updated.'));
    }

    public function destroy(Request $request, StudentExperience $experience): RedirectResponse
    {
        $this->ensureOwnership($request, $experience);

        $experience->delete();

        return back()->with('status', __('Experience removed.'));
    }

    /**
     * @return array<string, mixed>
     */
    private function attributes(SaveStudentExperienceRequest $request): array
    {
        $data = $request->validated();
        $isCurrent = $request->boolean('is_current');

        unset($data['is_current']);

        return [
            ...$data,
            'is_current' => $isCurrent,
            'end_date' => $isCurrent ? null : ($data['end_date'] ?? null),
        ];
    }

    private function ensureOwnership(Request $request, StudentExperience $experience): void
    {
        abort_unless(
            $experience->student_profile_id === $request->user()->studentProfileOrCreate()->id,
            404,
        );
    }
}
