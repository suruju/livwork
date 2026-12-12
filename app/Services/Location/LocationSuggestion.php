<?php

namespace App\Services\Location;

final readonly class LocationSuggestion
{
    public function __construct(
        public string $id,
        public string $label,
        public ?string $city = null,
        public ?string $country = null,
    ) {}

    /**
     * @return array{id: string, label: string, city: ?string, country: ?string}
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'label' => $this->label,
            'city' => $this->city,
            'country' => $this->country,
        ];
    }
}
