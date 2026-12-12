<?php

namespace App\Enums;

enum HousingInquiryStatus: string
{
    case Pending = 'pending';
    case Reviewing = 'reviewing';
    case Accepted = 'accepted';
    case Declined = 'declined';
    case Withdrawn = 'withdrawn';

    public function label(): string
    {
        return match ($this) {
            self::Pending => __('Pending'),
            self::Reviewing => __('In review'),
            self::Accepted => __('Accepted'),
            self::Declined => __('Declined'),
            self::Withdrawn => __('Withdrawn'),
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::Pending => 'info',
            self::Reviewing => 'warning',
            self::Accepted => 'success',
            self::Declined => 'danger',
            self::Withdrawn => 'neutral',
        };
    }

    public function isWithdrawable(): bool
    {
        return ! in_array($this, [self::Declined, self::Withdrawn], true);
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

    /**
     * @return array<string, string>
     */
    public static function hostOptions(): array
    {
        return collect([self::Reviewing, self::Accepted, self::Declined])
            ->mapWithKeys(fn (self $status): array => [$status->value => $status->label()])
            ->all();
    }
}
