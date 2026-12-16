<?php

namespace App\Enums;

enum ReservationCancellationRequestStatus: string
{
    case PendingAdminReview = 'pending_admin_review';
    case PendingSeekerConfirmation = 'pending_seeker_confirmation';
    case Confirmed = 'confirmed';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::PendingAdminReview => __('Awaiting admin review'),
            self::PendingSeekerConfirmation => __('Awaiting seeker confirmation'),
            self::Confirmed => __('Cancellation confirmed'),
            self::Rejected => __('Cancellation rejected'),
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::PendingAdminReview => 'warning',
            self::PendingSeekerConfirmation => 'info',
            self::Confirmed => 'success',
            self::Rejected => 'danger',
        };
    }

    public function isPending(): bool
    {
        return in_array($this, [self::PendingAdminReview, self::PendingSeekerConfirmation], true);
    }
}
