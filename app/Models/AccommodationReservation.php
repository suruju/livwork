<?php

namespace App\Models;

use App\Enums\AccommodationReservationStatus;
use Database\Factories\AccommodationReservationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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
            'confirmed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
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

    public function isOwnedByStudent(User $user): bool
    {
        return $this->user_id === $user->id;
    }

    public function isOwnedByHost(User $user): bool
    {
        return $this->property?->isOwnedBy($user) ?? false;
    }
}
