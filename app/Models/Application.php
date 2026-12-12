<?php

namespace App\Models;

use App\Enums\ApplicationStatus;
use Database\Factories\ApplicationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'vacancy_id',
    'student_profile_id',
    'status',
    'cover_letter',
    'status_updated_at',
])]
class Application extends Model
{
    /** @use HasFactory<ApplicationFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ApplicationStatus::class,
            'status_updated_at' => 'datetime',
        ];
    }

    public function vacancy(): BelongsTo
    {
        return $this->belongsTo(Vacancy::class);
    }

    public function studentProfile(): BelongsTo
    {
        return $this->belongsTo(StudentProfile::class);
    }

    public function isOwnedByStudent(User $user): bool
    {
        return $this->studentProfile->user_id === $user->id;
    }

    public function isOwnedByEmployer(User $user): bool
    {
        return $this->vacancy->company->user_id === $user->id;
    }

    public function isWithdrawable(): bool
    {
        return $this->status->isWithdrawable();
    }
}
