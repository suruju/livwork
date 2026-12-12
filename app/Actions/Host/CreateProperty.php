<?php

namespace App\Actions\Host;

use App\Enums\PropertyStatus;
use App\Models\HostProfile;
use App\Models\Property;
use Illuminate\Support\Str;

class CreateProperty
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(HostProfile $hostProfile, array $data): Property
    {
        return $hostProfile->properties()->create([
            ...$data,
            'slug' => $this->uniqueSlug($data['title']),
            'status' => PropertyStatus::Draft,
        ]);
    }

    private function uniqueSlug(string $title): string
    {
        $base = Str::limit(Str::slug($title), 150, '');
        $base = $base !== '' ? $base : 'property';
        $slug = $base;
        $suffix = 2;

        while (Property::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }
}
