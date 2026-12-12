<?php

namespace App\Http\Controllers;

use App\Services\Location\LocationAutocomplete;
use App\Services\Location\LocationSuggestion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LocationAutocompleteController extends Controller
{
    public function suggest(Request $request, LocationAutocomplete $autocomplete): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['required', 'string', 'min:2', 'max:80'],
        ]);

        $suggestions = array_map(
            static fn (LocationSuggestion $suggestion): array => $suggestion->toArray(),
            $autocomplete->suggest($validated['q']),
        );

        return response()->json([
            'suggestions' => $suggestions,
        ]);
    }

    public function resolve(Request $request, LocationAutocomplete $autocomplete): JsonResponse
    {
        $validated = $request->validate([
            'id' => ['required', 'string', 'max:300'],
        ]);

        return response()->json([
            'location' => $autocomplete->resolve($validated['id'])?->toArray(),
        ]);
    }
}
