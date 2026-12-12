<?php

namespace App\Enums;

enum RoomType: string
{
    case PrivateRoom = 'private_room';
    case SharedRoom = 'shared_room';
    case EntirePlace = 'entire_place';

    public function label(): string
    {
        return match ($this) {
            self::PrivateRoom => __('Private room'),
            self::SharedRoom => __('Shared room'),
            self::EntirePlace => __('Entire place'),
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
