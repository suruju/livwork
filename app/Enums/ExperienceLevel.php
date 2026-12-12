<?php

namespace App\Enums;

enum ExperienceLevel: string
{
    case Entry = 'entry';
    case Mid = 'mid';
    case Senior = 'senior';

    public function label(): string
    {
        return match ($this) {
            self::Entry => __('Entry level'),
            self::Mid => __('Mid level'),
            self::Senior => __('Senior level'),
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $level): array => [$level->value => $level->label()])
            ->all();
    }
}
