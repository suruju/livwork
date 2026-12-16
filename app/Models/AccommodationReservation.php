<?php

namespace App\Models;

use App\Enums\AccommodationReservationStatus;
use App\Enums\ReservationCancellationRequestStatus;
use Database\Factories\AccommodationReservationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'property_id',
    'student_profile_id',
    'user_id',
    'check_in',
    'check_out',
    'guests',
    'message',
    'host_response',
    'status',
    'cancellation_request_status',
    'cancellation_reason',
    'cancellation_requested_at',
    'cancellation_requested_by',
    'cancellation_admin_note',
    'cancellation_seeker_confirmed_at',
    'cancellation_reviewed_at',
    'cancellation_reviewed_by',
    'confirmed_at',
    'cancelled_at',
])]
class AccommodationReservation extends Model
{
    /** @use HasFactory<AccommodationReservationFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'check_in' => 'date',
            'check_out' => 'date',
            'guests' => 'integer',
            'status' => AccommodationReservationStatus::class,
            'cancellation_request_status' => ReservationCancellationRequestStatus::class,
            'cancellation_requested_at' => 'datetime',
            'cancellation_seeker_confirmed_at' => 'datetime',
            'cancellation_reviewed_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function payment(): HasOne
    {
        return $this->hasOne(AccommodationReservationPayment::class);
    }

    public function studentProfile(): BelongsTo
    {
        return $this->belongsTo(StudentProfile::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    #[Scope]
    protected function confirmed(Builder $query): Builder
    {
        return $query->where('status', AccommodationReservationStatus::Confirmed);
    }

    public function isPending(): bool
    {
        return $this->status === AccommodationReservationStatus::Pending;
    }

    public function isConfirmed(): bool
    {
        return $this->status === AccommodationReservationStatus::Confirmed;
    }

    public function cancellationRequestStatus(): ?ReservationCancellationRequestStatus
    {
        return $this->cancellation_request_status;
    }

    public function hasPendingCancellationRequest(): bool
    {
        return $this->cancellation_request_status?->isPending() ?? false;
    }

    public function requestedCancellationBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancellation_requested_by');
    }

    public function cancellationReviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancellation_reviewed_by');
    }

    public function isOwnedByStudent(User $user): bool
    {
        return $this->user_id === $user->id;
    }

    public function isOwnedByHost(User $user): bool
    {
        return $this->property?->isOwnedBy($user) ?? false;
    }
}
