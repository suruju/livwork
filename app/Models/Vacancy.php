<?php

namespace App\Models;

use App\Enums\EmploymentType;
use App\Enums\ExperienceLevel;
use App\Enums\SalaryPeriod;
use App\Enums\StudyLevel;
use App\Enums\VacancyStatus;
use App\Enums\WorkplaceType;
use Database\Factories\VacancyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'company_id',
    'title',
    'slug',
    'summary',
    'description',
    'responsibilities',
    'requirements',
    'benefits',
    'application_url',
    'employment_type',
    'workplace_type',
    'city',
    'country',
    'salary_min',
    'salary_max',
    'salary_currency',
    'salary_period',
    'hours_per_week',
    'start_date',
    'application_deadline',
    'positions_available',
    'required_skills',
    'preferred_skills',
    'min_study_level',
    'experience_level',
    'status',
    'preview_student_profile_id',
    'preview_student_profile_ids',
    'preview_locked_at',
    'preview_applicant_profile_ids',
    'preview_applicant_locked_at',
    'published_at',
    'closed_at',
])]
#[RouteKey('slug')]
class Vacancy extends Model
{
    /** @use HasFactory<VacancyFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'employment_type' => EmploymentType::class,
            'workplace_type' => WorkplaceType::class,
            'salary_min' => 'integer',
            'salary_max' => 'integer',
            'salary_period' => SalaryPeriod::class,
            'hours_per_week' => 'integer',
            'start_date' => 'date',
            'application_deadline' => 'date',
            'positions_available' => 'integer',
            'required_skills' => 'array',
            'preferred_skills' => 'array',
            'min_study_level' => StudyLevel::class,
            'experience_level' => ExperienceLevel::class,
            'status' => VacancyStatus::class,
            'preview_student_profile_ids' => 'array',
            'preview_locked_at' => 'datetime',
            'preview_applicant_profile_ids' => 'array',
            'preview_applicant_locked_at' => 'datetime',
            'published_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    public function jobMatches(): HasMany
    {
        return $this->hasMany(JobMatch::class);
    }

    public function qualifiedJobMatches(): HasMany
    {
        return $this->hasMany(JobMatch::class)
            ->recommended()
            ->whereHas('studentProfile', fn (Builder $query): Builder => $query->hasQualificationDetails());
    }

    public function previewStudentProfile(): BelongsTo
    {
        return $this->belongsTo(StudentProfile::class, 'preview_student_profile_id');
    }

    public function candidateUnlock(): HasOne
    {
        return $this->hasOne(VacancyUnlock::class);
    }

    public function meetingRequests(): HasMany
    {
        return $this->hasMany(MeetingRequest::class);
    }

    public function meetingRequest(): HasOne
    {
        return $this->hasOne(MeetingRequest::class);
    }

    public function appointmentPayments(): HasMany
    {
        return $this->hasMany(AppointmentPayment::class);
    }

    #[Scope]
    protected function open(Builder $query): Builder
    {
        return $query
            ->where('status', VacancyStatus::Published)
            ->where(function (Builder $query): void {
                $query
                    ->whereNull('application_deadline')
                    ->orWhereDate('application_deadline', '>=', today());
            });
    }

    #[Scope]
    protected function search(Builder $query, ?string $search): Builder
    {
        $term = trim((string) $search);

        if ($term === '') {
            return $query;
        }

        $like = '%'.$term.'%';

        return $query->where(function (Builder $query) use ($like): void {
            $query
                ->where('title', 'like', $like)
                ->orWhere('summary', 'like', $like)
                ->orWhere('description', 'like', $like)
                ->orWhereHas('company', fn (Builder $query): Builder => $query->where('name', 'like', $like));
        });
    }

    public function isOpen(): bool
    {
        return $this->status === VacancyStatus::Published
            && ($this->application_deadline === null || $this->application_deadline->isToday() || $this->application_deadline->isFuture());
    }

    public function isOwnedBy(User $user): bool
    {
        return $this->company->user_id === $user->id;
    }

    public function hasPaidCandidateAccess(): bool
    {
        $unlock = $this->relationLoaded('candidateUnlock')
            ? $this->candidateUnlock
            : $this->candidateUnlock()->first();

        return $this->isOpen()
            && ($unlock?->isPaid() ?? false);
    }

    public function hasPaidRecordAccess(): bool
    {
        $unlock = $this->relationLoaded('candidateUnlock')
            ? $this->candidateUnlock
            : $this->candidateUnlock()->first();

        return $unlock?->isPaid() ?? false;
    }

    /**
     * @return array<int, int>
     */
    public function previewStudentProfileIds(): array
    {
        $ids = $this->preview_student_profile_ids;

        if (is_array($ids) && $ids !== []) {
            return array_values(array_map('intval', $ids));
        }

        return $this->preview_student_profile_id !== null
            ? [(int) $this->preview_student_profile_id]
            : [];
    }

    /**
     * @return array<int, int>
     */
    public function previewApplicantProfileIds(): array
    {
        $ids = $this->preview_applicant_profile_ids;

        return is_array($ids)
            ? array_values(array_map('intval', $ids))
            : [];
    }

    public function salaryLabel(): ?string
    {
        if ($this->salary_min === null && $this->salary_max === null) {
            return null;
        }

        $currency = config('livwork.currencies.'.$this->salary_currency, $this->salary_currency);
        $format = fn (int $value): string => $currency.number_format($value);

        $amount = match (true) {
            $this->salary_min !== null && $this->salary_max !== null => $format($this->salary_min).' – '.$format($this->salary_max),
            $this->salary_min !== null => __('From ').$format($this->salary_min),
            default => __('Up to ').$format((int) $this->salary_max),
        };

        return $amount.' '.mb_strtolower($this->salary_period->label());
    }
}
