<?php

namespace App\Enums;

enum EmploymentType: string
{
    case FullTime = 'full_time';
    case PartTime = 'part_time';
    case Internship = 'internship';
    case Contract = 'contract';
    case Temporary = 'temporary';
    case Volunteer = 'volunteer';

    public function label(): string
    {
        return match ($this) {
            self::FullTime => __('Full-time'),
            self::PartTime => __('Part-time'),
            self::Internship => __('Internship'),
            self::Contract => __('Contract'),
            self::Temporary => __('Temporary'),
            self::Volunteer => __('Volunteer'),
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $type): array => [$type->value => $type->label()])
            ->all();
    }
}
