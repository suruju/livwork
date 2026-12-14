<?php

namespace App\Models;

use App\Enums\AppointmentPaymentStatus;
use Database\Factories\JobMatchFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'student_profile_id',
    'vacancy_id',
    'score',
    'breakdown',
    'calculated_at',
    'shortlisted_at',
])]
class JobMatch extends Model
{
    /** @use HasFactory<JobMatchFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'score' => 'integer',
            'breakdown' => 'array',
            'calculated_at' => 'datetime',
            'shortlisted_at' => 'datetime',
        ];
    }

    public function studentProfile(): BelongsTo
    {
        return $this->belongsTo(StudentProfile::class);
    }

    public function vacancy(): BelongsTo
    {
        return $this->belongsTo(Vacancy::class);
    }

    #[Scope]
    protected function forProfile(Builder $query, StudentProfile $profile): Builder
    {
        return $query->where('student_profile_id', $profile->id);
    }

    #[Scope]
    protected function recommended(Builder $query): Builder
    {
        return $query->where('score', '>=', (int) config('livwork.matching.recommended_threshold', 40));
    }

    #[Scope]
    protected function shortlisted(Builder $query): Builder
    {
        return $query->whereNotNull('shortlisted_at');
    }

    public function isShortlisted(): bool
    {
        return $this->shortlisted_at !== null;
    }

    /**
     * Whether the candidate has completed the interview deposit payment
     * for this vacancy (paid, deposit kept, or partially refunded counts;
     * a pending or cancelled checkout does not).
     */
    public function hasCompletedAppointmentPayment(): bool
    {
        return AppointmentPayment::query()
            ->where('vacancy_id', $this->vacancy_id)
            ->where('student_profile_id', $this->student_profile_id)
            ->whereIn('status', [
                AppointmentPaymentStatus::Paid,
                AppointmentPaymentStatus::Forfeited,
                AppointmentPaymentStatus::RefundedPartial,
            ])
            ->exists();
    }

    public function bandLabel(): string
    {
        return match (true) {
            $this->score >= 80 => __('Strong match'),
            $this->score >= 60 => __('Good match'),
            $this->score >= 40 => __('Possible match'),
            default => __('Low match'),
        };
    }

    public function bandVariant(): string
    {
        return match (true) {
            $this->score >= 80 => 'success',
            $this->score >= 60 => 'brand',
            $this->score >= 40 => 'info',
            default => 'neutral',
        };
    }
}
