<?php

namespace App\Enums;

enum AccommodationCategory: string
{
    case PrivateRoomSharedProperty = 'private_room_shared_property';
    case SharedBedroom = 'shared_bedroom';
    case EntireApartment = 'entire_apartment';
    case PrivateStudio = 'private_studio';
    case SharedHouse = 'shared_house';
    case StudentResidence = 'student_residence';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::PrivateRoomSharedProperty => __('Private room in shared property'),
            self::SharedBedroom => __('Shared bedroom'),
            self::EntireApartment => __('Entire apartment'),
            self::PrivateStudio => __('Private studio'),
            self::SharedHouse => __('Shared house'),
            self::StudentResidence => __('Student residence'),
            self::Other => __('Other accommodation'),
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $category): array => [$category->value => $category->label()])
            ->all();
    }
}
