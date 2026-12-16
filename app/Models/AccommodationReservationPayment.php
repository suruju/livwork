<?php

namespace App\Models;

use App\Enums\AccommodationReservationPaymentStatus;
use Database\Factories\AccommodationReservationPaymentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'accommodation_reservation_id',
    'user_id',
    'amount_minor',
    'host_release_minor',
    'currency',
    'gateway',
    'gateway_mode',
    'status',
    'gateway_reference',
    'capture_reference',
    'refund_reference',
    'prn',
    'checkout_url',
    'expires_at',
    'paid_at',
    'arrived_at',
    'disputed_at',
    'released_at',
    'released_by',
    'refunded_at',
    'refunded_by',
    'forfeited_at',
])]
class AccommodationReservationPayment extends Model
{
    /** @use HasFactory<AccommodationReservationPaymentFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount_minor' => 'integer',
            'host_release_minor' => 'integer',
            'status' => AccommodationReservationPaymentStatus::class,
            'expires_at' => 'datetime',
            'paid_at' => 'datetime',
            'arrived_at' => 'datetime',
            'disputed_at' => 'datetime',
            'released_at' => 'datetime',
            'refunded_at' => 'datetime',
            'forfeited_at' => 'datetime',
        ];
    }

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(AccommodationReservation::class, 'accommodation_reservation_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function releasedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'released_by');
    }

    public function refundedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'refunded_by');
    }

    public function isPendingCheckout(): bool
    {
        return $this->status === AccommodationReservationPaymentStatus::PendingCheckout;
    }

    public function isHeld(): bool
    {
        return $this->status === AccommodationReservationPaymentStatus::Held;
    }

    public function studentRemainderMinor(): int
    {
        return max(0, $this->amount_minor - min($this->host_release_minor, $this->amount_minor));
    }

    public function amountLabel(): string
    {
        return $this->currency.' '.number_format($this->amount_minor / 100, 2);
    }

    public function hostReleaseLabel(): string
    {
        return $this->currency.' '.number_format(min($this->host_release_minor, $this->amount_minor) / 100, 2);
    }
}
