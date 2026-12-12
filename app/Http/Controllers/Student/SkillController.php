<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Http\Requests\Student\SaveStudentSkillRequest;
use App\Models\StudentSkill;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SkillController extends Controller
{
    public function store(SaveStudentSkillRequest $request): RedirectResponse
    {
        $profile = $request->user()->studentProfileOrCreate();

        $profile->skills()->create([
            'name' => $request->validated('name'),
            'sort_order' => ((int) $profile->skills()->max('sort_order')) + 1,
        ]);

        return back()->with('status', __('Skill added.'));
    }

    public function update(SaveStudentSkillRequest $request, StudentSkill $skill): RedirectResponse
    {
        $this->ensureOwnership($request, $skill);

        $skill->update(['name' => $request->validated('name')]);

        return back()->with('status', __('Skill updated.'));
    }

    public function destroy(Request $request, StudentSkill $skill): RedirectResponse
    {
        $this->ensureOwnership($request, $skill);

        $skill->delete();

        return back()->with('status', __('Skill removed.'));
    }

    private function ensureOwnership(Request $request, StudentSkill $skill): void
    {
        abort_unless(
            $skill->student_profile_id === $request->user()->studentProfileOrCreate()->id,
            404,
        );
    }
}
