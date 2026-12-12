<?php

namespace App\Models;

use App\Enums\MeetingRequestStatus;
use Database\Factories\MeetingRequestFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'vacancy_id',
    'company_id',
    'requested_by',
    'status',
    'scheduled_at',
])]
class MeetingRequest extends Model
{
    /** @use HasFactory<MeetingRequestFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => MeetingRequestStatus::class,
            'scheduled_at' => 'datetime',
        ];
    }

    public function vacancy(): BelongsTo
    {
        return $this->belongsTo(Vacancy::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function appointmentPayments(): HasMany
    {
        return $this->hasMany(AppointmentPayment::class);
    }

    #[Scope]
    protected function pending(Builder $query): Builder
    {
        return $query->where('status', MeetingRequestStatus::Pending);
    }

    public function isPending(): bool
    {
        return $this->status === MeetingRequestStatus::Pending;
    }

    public function isScheduled(): bool
    {
        return $this->status === MeetingRequestStatus::Scheduled;
    }

    public function isDeclined(): bool
    {
        return $this->status === MeetingRequestStatus::Declined;
    }
}
