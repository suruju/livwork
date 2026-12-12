<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Employer = 'employer';
    case Host = 'host';
    case Student = 'student';

    public function label(): string
    {
        return match ($this) {
            self::Admin => __('Administrator'),
            self::Employer => __('Employer'),
            self::Host => __('Host'),
            self::Student => __('Student'),
        };
    }

    public function registrationLabel(): string
    {
        return match ($this) {
            self::Admin => __('Administrator'),
            self::Employer => __('Employer'),
            self::Host => __('Shared Residence'),
            self::Student => __('Job Seeker'),
        };
    }

    public function dashboardRouteName(): string
    {
        return match ($this) {
            self::Admin => 'admin.dashboard',
            self::Employer => 'employer.dashboard',
            self::Host => 'host.dashboard',
            self::Student => 'student.dashboard',
        };
    }

    /**
     * @return array<int, self>
     */
    public static function selfRegistrationOptions(): array
    {
        return [self::Student, self::Employer, self::Host];
    }

    /**
     * @return array<int, string>
     */
    public static function selfRegistrationValues(): array
    {
        return array_map(static fn (self $role): string => $role->value, self::selfRegistrationOptions());
    }
}
