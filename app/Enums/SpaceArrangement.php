<?php

namespace App\Enums;

enum SpaceArrangement: string
{
    case Private = 'private';
    case Shared = 'shared';

    public function label(): string
    {
        return match ($this) {
            self::Private => __('Private'),
            self::Shared => __('Shared'),
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $arrangement): array => [$arrangement->value => $arrangement->label()])
            ->all();
    }
}
