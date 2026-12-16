<?php

namespace App\Enums;

enum AccommodationReservationPaymentStatus: string
{
    case PendingCheckout = 'pending_checkout';
    case Held = 'held';
    case Confirmed = 'confirmed';
    case ArrivalReported = 'arrival_reported';
    case Disputed = 'disputed';
    case Released = 'released_to_host';
    case Refunded = 'refunded';
    case PartiallyRefunded = 'partially_refunded';
    case Forfeited = 'forfeited';

    public function label(): string
    {
        return match ($this) {
            self::PendingCheckout => __('Pending checkout'),
            self::Held => __('Held — awaiting host'),
            self::Confirmed => __('Confirmed — awaiting arrival'),
            self::ArrivalReported => __('Arrival reported'),
            self::Disputed => __('Disputed'),
            self::Released => __('Released to host'),
            self::Refunded => __('Refunded'),
            self::PartiallyRefunded => __('Partially refunded'),
            self::Forfeited => __('Forfeited'),
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::PendingCheckout => 'neutral',
            self::Held => 'warning',
            self::Confirmed => 'info',
            self::ArrivalReported => 'violet',
            self::Disputed => 'danger',
            self::Released => 'success',
            self::Refunded => 'success',
            self::PartiallyRefunded => 'warning',
            self::Forfeited => 'danger',
        };
    }
}
