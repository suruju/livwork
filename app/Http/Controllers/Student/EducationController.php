<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Http\Requests\Student\SaveStudentEducationRequest;
use App\Models\StudentEducation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class EducationController extends Controller
{
    public function store(SaveStudentEducationRequest $request): RedirectResponse
    {
        $profile = $request->user()->studentProfileOrCreate();
        $data = $this->attributes($request);

        $profile->educations()->create([
            ...$data,
            'sort_order' => ((int) $profile->educations()->max('sort_order')) + 1,
        ]);

        return back()->with('status', __('Education added.'));
    }

    public function update(SaveStudentEducationRequest $request, StudentEducation $education): RedirectResponse
    {
        $this->ensureOwnership($request, $education);

        $education->update($this->attributes($request));

        return back()->with('status', __('Education updated.'));
    }

    public function destroy(Request $request, StudentEducation $education): RedirectResponse
    {
        $this->ensureOwnership($request, $education);

        $education->delete();

        return back()->with('status', __('Education removed.'));
    }

    /**
     * @return array<string, mixed>
     */
    private function attributes(SaveStudentEducationRequest $request): array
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

    private function ensureOwnership(Request $request, StudentEducation $education): void
    {
        abort_unless(
            $education->student_profile_id === $request->user()->studentProfileOrCreate()->id,
            404,
        );
    }
}
