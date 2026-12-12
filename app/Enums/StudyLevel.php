<?php

namespace App\Enums;

enum StudyLevel: string
{
    case Language = 'language';
    case Foundation = 'foundation';
    case Bachelor = 'bachelor';
    case Masters = 'masters';
    case Doctorate = 'doctorate';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Language => __('Language course'),
            self::Foundation => __('Foundation programme'),
            self::Bachelor => __('Bachelor’s degree'),
            self::Masters => __('Master’s degree'),
            self::Doctorate => __('Doctorate'),
            self::Other => __('Other study level'),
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
