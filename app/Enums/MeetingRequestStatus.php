<?php

namespace App\Enums;

enum MeetingRequestStatus: string
{
    case Pending = 'pending';
    case Scheduled = 'scheduled';
    case Declined = 'declined';

    public function label(): string
    {
        return match ($this) {
            self::Pending => __('Pending'),
            self::Scheduled => __('Scheduled'),
            self::Declined => __('Declined'),
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Scheduled => 'success',
            self::Declined => 'danger',
        };
    }
}
