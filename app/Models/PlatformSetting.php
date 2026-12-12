<?php

namespace App\Models;

use Database\Factories\PlatformSettingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'name',
    'value',
])]
class PlatformSetting extends Model
{
    /** @use HasFactory<PlatformSettingFactory> */
    use HasFactory;

    public static function valueFor(string $name, ?string $default = null): ?string
    {
        return static::query()
            ->where('name', $name)
            ->value('value') ?? $default;
    }

    public static function putValue(string $name, ?string $value): void
    {
        static::query()->updateOrCreate(
            ['name' => $name],
            ['value' => $value],
        );
    }
}
