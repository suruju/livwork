<?php

namespace App\Enums;

enum LocationAutocompleteProvider: string
{
    case Photon = 'photon';
    case Google = 'google';

    public function label(): string
    {
        return match ($this) {
            self::Photon => __('Photon (OpenStreetMap)'),
            self::Google => __('Google Places'),
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $provider): array => [$provider->value => $provider->label()])
            ->all();
    }
}
