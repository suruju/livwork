<?php

namespace App\Models;

use Database\Factories\StudentEducationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'student_profile_id',
    'institution',
    'degree',
    'field_of_study',
    'location',
    'start_date',
    'end_date',
    'is_current',
    'description',
    'sort_order',
])]
class StudentEducation extends Model
{
    /** @use HasFactory<StudentEducationFactory> */
    use HasFactory;

    protected $table = 'student_educations';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'is_current' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function studentProfile(): BelongsTo
    {
        return $this->belongsTo(StudentProfile::class);
    }
}
