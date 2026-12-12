<?php

namespace App\Enums;

enum ApplicationStatus: string
{
    case Submitted = 'submitted';
    case Reviewed = 'reviewed';
    case Shortlisted = 'shortlisted';
    case Rejected = 'rejected';
    case Withdrawn = 'withdrawn';

    public function label(): string
    {
        return match ($this) {
            self::Submitted => __('Submitted'),
            self::Reviewed => __('In review'),
            self::Shortlisted => __('Shortlisted'),
            self::Rejected => __('Not selected'),
            self::Withdrawn => __('Withdrawn'),
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::Submitted => 'info',
            self::Reviewed => 'warning',
            self::Shortlisted => 'success',
            self::Rejected => 'danger',
            self::Withdrawn => 'neutral',
        };
    }

    public function isWithdrawable(): bool
    {
        return ! in_array($this, [self::Rejected, self::Withdrawn], true);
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
    public static function employerOptions(): array
    {
        return collect([self::Reviewed, self::Shortlisted, self::Rejected])
            ->mapWithKeys(fn (self $status): array => [$status->value => $status->label()])
            ->all();
    }
}
