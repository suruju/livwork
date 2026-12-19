<?php

namespace App\Models;

use App\Enums\AppointmentPaymentStatus;
use App\Enums\AppointmentReminderStage;
use Carbon\CarbonInterface;
use Database\Factories\AppointmentPaymentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'meeting_request_id',
    'vacancy_id',
    'company_id',
    'student_profile_id',
    'user_id',
    'notification_id',
    'amount_minor',
    'refundable_minor',
    'non_refundable_minor',
    'currency',
    'gateway',
    'gateway_mode',
    'status',
    'interview_status',
    'gateway_reference',
    'capture_reference',
    'refund_reference',
    'refunded_by',
    'prn',
    'scheduled_for',
    'reminder_two_days_at',
    'reminder_one_day_at',
    'reminder_two_hours_at',
    'agreed_to_terms_at',
    'paid_at',
    'refunded_at',
])]
class AppointmentPayment extends Model
{
    /** @use HasFactory<AppointmentPaymentFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount_minor' => 'integer',
            'refundable_minor' => 'integer',
            'non_refundable_minor' => 'integer',
            'status' => AppointmentPaymentStatus::class,
            'scheduled_for' => 'datetime',
            'reminder_two_days_at' => 'datetime',
            'reminder_one_day_at' => 'datetime',
            'reminder_two_hours_at' => 'datetime',
            'agreed_to_terms_at' => 'datetime',
            'paid_at' => 'datetime',
            'refunded_at' => 'datetime',
        ];
    }

    public function meetingRequest(): BelongsTo
    {
        return $this->belongsTo(MeetingRequest::class);
    }

    public function vacancy(): BelongsTo
    {
        return $this->belongsTo(Vacancy::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function studentProfile(): BelongsTo
    {
        return $this->belongsTo(StudentProfile::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function refundedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'refunded_by');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(AppointmentMessage::class)->oldest();
    }

    /**
     * @return list<AppointmentPaymentStatus>
     */
    public static function scheduledStatuses(): array
    {
        return [
            AppointmentPaymentStatus::Paid,
            AppointmentPaymentStatus::RefundedPartial,
            AppointmentPaymentStatus::Forfeited,
        ];
    }

    /**
     * Deposits that represent a scheduled candidate appointment.
     */
    public function scopeScheduled(Builder $query): Builder
    {
        return $query->whereIn('status', static::scheduledStatuses());
    }

    public function isScheduled(): bool
    {
        return in_array($this->status, static::scheduledStatuses(), true);
    }

    public function isPending(): bool
    {
        return $this->status === AppointmentPaymentStatus::Pending;
    }

    public function isPaid(): bool
    {
        return $this->status === AppointmentPaymentStatus::Paid;
    }

    /**
     * Paid deposits awaiting a refund: the employer denied the candidate
     * after the interview, so the refundable portion is still held.
     */
    public function scopePendingRefund(Builder $query): Builder
    {
        return $query
            ->where('status', AppointmentPaymentStatus::Paid)
            ->where('interview_status', 'denied');
    }

    /**
     * Deposits whose refundable portion has been refunded.
     */
    public function scopeRefunded(Builder $query): Builder
    {
        return $query->where('status', AppointmentPaymentStatus::RefundedPartial);
    }

    public function canBeRescheduled(): bool
    {
        return $this->scheduled_for !== null
            && in_array($this->status, [
                AppointmentPaymentStatus::Paid,
                AppointmentPaymentStatus::Forfeited,
            ], true);
    }

    /**
     * Reminder stages that are due now but have not been sent yet, in
     * chronological order (2 days, then 1 day, then 2 hours before).
     *
     * @return list<AppointmentReminderStage>
     */
    public function dueReminderStages(?CarbonInterface $now = null): array
    {
        if ($this->scheduled_for === null) {
            return [];
        }

        $now ??= now();

        $due = [];

        foreach (AppointmentReminderStage::ordered() as $stage) {
            if ($this->{$stage->column()} !== null) {
                continue;
            }

            $dueAt = $this->scheduled_for->copy()->sub($stage->interval());

            if ($now->greaterThanOrEqualTo($dueAt)) {
                $due[] = $stage;
            }
        }

        return $due;
    }

    public function interviewStatusLabel(): string
    {
        return match ($this->interview_status) {
            'hired' => __('Hired'),
            'denied' => __('Denied'),
            default => __('Pending'),
        };
    }

    public function amountLabel(): string
    {
        return $this->currency.' '.number_format($this->amount_minor / 100, 2);
    }

    public function refundableLabel(): string
    {
        return $this->currency.' '.number_format($this->refundable_minor / 100, 2);
    }

    public function nonRefundableLabel(): string
    {
        return $this->currency.' '.number_format($this->non_refundable_minor / 100, 2);
    }
}
