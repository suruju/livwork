<?php

namespace App\Models;

use App\Enums\StudyLevel;
use Database\Factories\StudentProfileFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'user_id',
    'phone',
    'headline',
    'summary',
    'city',
    'country',
    'nationality',
    'arrival_date',
    'study_level',
    'institution',
    'field_of_study',
    'graduation_date',
    'budget_min',
    'budget_max',
    'currency',
    'expected_salary_min',
    'expected_salary_max',
    'expected_salary_currency',
    'preferred_city',
    'linkedin_url',
    'portfolio_url',
    'avatar_path',
    'resume_path',
    'resume_original_name',
])]
class StudentProfile extends Model
{
    /** @use HasFactory<StudentProfileFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'arrival_date' => 'date',
            'graduation_date' => 'date',
            'study_level' => StudyLevel::class,
            'budget_min' => 'integer',
            'budget_max' => 'integer',
            'expected_salary_min' => 'integer',
            'expected_salary_max' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function experiences(): HasMany
    {
        return $this->hasMany(StudentExperience::class)->orderBy('sort_order')->orderBy('id');
    }

    public function educations(): HasMany
    {
        return $this->hasMany(StudentEducation::class)->orderBy('sort_order')->orderBy('id');
    }

    public function skills(): HasMany
    {
        return $this->hasMany(StudentSkill::class)->orderBy('sort_order')->orderBy('id');
    }

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    public function housingInquiries(): HasMany
    {
        return $this->hasMany(HousingInquiry::class);
    }

    public function jobMatches(): HasMany
    {
        return $this->hasMany(JobMatch::class);
    }

    #[Scope]
    protected function hasQualificationDetails(Builder $query): Builder
    {
        return $query
            ->whereNotNull('arrival_date')
            ->whereNotNull('preferred_city')
            ->whereRaw("TRIM(preferred_city) <> ''")
            ->whereNotNull('country')
            ->whereRaw("TRIM(country) <> ''");
    }

    public function appointmentPayments(): HasMany
    {
        return $this->hasMany(AppointmentPayment::class);
    }

    public function hasMatchingSignals(): bool
    {
        $hasSkills = $this->relationLoaded('skills')
            ? $this->skills->isNotEmpty()
            : $this->skills()->exists();

        $hasExperiences = $this->relationLoaded('experiences')
            ? $this->experiences->isNotEmpty()
            : $this->experiences()->exists();

        return filled($this->headline)
            || filled($this->summary)
            || $this->study_level !== null
            || filled($this->city)
            || filled($this->preferred_city)
            || $hasSkills
            || $hasExperiences;
    }

    public function isOwnedBy(User $user): bool
    {
        return $this->user_id === $user->id;
    }

    protected function avatarUrl(): Attribute
    {
        return Attribute::get(
            fn (): ?string => $this->avatar_path
                ? Storage::disk('public')->url($this->avatar_path)
                : null,
        );
    }
}
