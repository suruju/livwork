<?php

namespace App\Enums;

use Carbon\CarbonInterval;

enum AppointmentReminderStage: string
{
    case TwoDays = 'two_days';
    case OneDay = 'one_day';
    case TwoHours = 'two_hours';

    public function interval(): CarbonInterval
    {
        return match ($this) {
            self::TwoDays => CarbonInterval::days(2),
            self::OneDay => CarbonInterval::day(),
            self::TwoHours => CarbonInterval::hours(2),
        };
    }

    public function column(): string
    {
        return match ($this) {
            self::TwoDays => 'reminder_two_days_at',
            self::OneDay => 'reminder_one_day_at',
            self::TwoHours => 'reminder_two_hours_at',
        };
    }

    public function timingLabel(): string
    {
        return match ($this) {
            self::TwoDays => __('in 2 days'),
            self::OneDay => __('in 1 day'),
            self::TwoHours => __('in 2 hours'),
        };
    }

    /**
     * Chronological order, from the earliest reminder to the latest.
     *
     * @return list<self>
     */
    public static function ordered(): array
    {
        return [self::TwoDays, self::OneDay, self::TwoHours];
    }
}
