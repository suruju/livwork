<?php

namespace App\Enums;

enum AppointmentPaymentStatus: string
{
    case Pending = 'pending';
    case Paid = 'paid';
    case Cancelled = 'cancelled';
    case RefundedPartial = 'refunded_partial';
    case Forfeited = 'forfeited';

    public function label(): string
    {
        return match ($this) {
            self::Pending => __('Payment pending'),
            self::Paid => __('Paid'),
            self::Cancelled => __('Cancelled'),
            self::RefundedPartial => __('Partially refunded'),
            self::Forfeited => __('Deposit kept'),
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Paid => 'success',
            self::Cancelled => 'neutral',
            self::RefundedPartial => 'info',
            self::Forfeited => 'success',
        };
    }
}
