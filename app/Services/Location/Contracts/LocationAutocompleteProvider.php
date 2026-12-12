<?php

namespace App\Services\Location\Contracts;

use App\Services\Location\LocationSuggestion;

interface LocationAutocompleteProvider
{
    /**
     * @return array<int, LocationSuggestion>
     */
    public function suggest(string $query): array;

    public function resolve(string $id): ?LocationSuggestion;
}
