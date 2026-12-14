<?php

namespace App\Enums;

enum FurnishingStatus: string
{
    case Furnished = 'furnished';
    case PartlyFurnished = 'partly_furnished';
    case Unfurnished = 'unfurnished';

    public function label(): string
    {
        return match ($this) {
            self::Furnished => __('Furnished'),
            self::PartlyFurnished => __('Partly furnished'),
            self::Unfurnished => __('Unfurnished'),
        };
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
}
