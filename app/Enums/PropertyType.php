<?php

namespace App\Enums;

enum PropertyType: string
{
    case Apartment = 'apartment';
    case House = 'house';
    case Studio = 'studio';
    case SharedHouse = 'shared_house';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Apartment => __('Apartment'),
            self::House => __('House'),
            self::Studio => __('Studio'),
            self::SharedHouse => __('Shared house'),
            self::Other => __('Other'),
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
