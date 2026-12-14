<?php

namespace App\Enums;

enum CancellationPolicy: string
{
    case Flexible = 'flexible';
    case Moderate = 'moderate';
    case Strict = 'strict';

    public function label(): string
    {
        return match ($this) {
            self::Flexible => __('Flexible'),
            self::Moderate => __('Moderate'),
            self::Strict => __('Strict'),
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Flexible => __('Free cancellation until a few days before arrival.'),
            self::Moderate => __('Free cancellation a week or more before arrival.'),
            self::Strict => __('Limited cancellation once a reservation is confirmed.'),
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $policy): array => [$policy->value => $policy->label()])
            ->all();
    }
}
