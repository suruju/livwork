<?php

namespace App\Enums;

enum PropertyStatus: string
{
    case Draft = 'draft';
    case PendingReview = 'pending_review';
    case Published = 'published';
    case ChangesRequested = 'changes_requested';
    case Rejected = 'rejected';
    case Suspended = 'suspended';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::Draft => __('Draft'),
            self::PendingReview => __('Pending review'),
            self::Published => __('Published'),
            self::ChangesRequested => __('Changes requested'),
            self::Rejected => __('Rejected'),
            self::Suspended => __('Suspended'),
            self::Closed => __('Closed'),
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::Draft => 'warning',
            self::PendingReview => 'info',
            self::Published => 'success',
            self::ChangesRequested => 'warning',
            self::Rejected => 'danger',
            self::Suspended => 'danger',
            self::Closed => 'neutral',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $status): array => [$status->value => $status->label()])
            ->all();
    }
}
