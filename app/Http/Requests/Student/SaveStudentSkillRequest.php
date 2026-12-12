<?php

namespace App\Http\Requests\Student;

use App\Models\StudentSkill;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveStudentSkillRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isStudent() ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $skill = $this->route('skill');
        $profileId = $this->user()?->studentProfile()->value('id');

        return [
            'name' => [
                'required',
                'string',
                'max:60',
                Rule::unique(StudentSkill::class, 'name')
                    ->where(fn ($query) => $query->where('student_profile_id', $profileId))
                    ->ignore($skill instanceof StudentSkill ? $skill->id : null),
            ],
        ];
    }
}
