<?php

namespace App\Http\Requests\Host;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SaveHostProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isVerifiedHost() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'languages' => $this->normalizeList($this->input('languages')),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'phone' => ['nullable', 'string', 'max:30'],
            'bio' => ['nullable', 'string', 'max:3000'],
            'city' => ['nullable', 'string', 'max:80'],
            'country' => ['nullable', 'string', 'max:80'],
            'languages' => ['nullable', 'array', 'max:8'],
            'languages.*' => ['string', 'max:40'],
        ];
    }

    /**
     * @return array<int, string>
     */
    private function normalizeList(mixed $value): array
    {
        $items = is_array($value) ? $value : explode(',', (string) $value);

        return collect($items)
            ->filter(fn (mixed $item): bool => is_string($item))
            ->map(fn (string $item): string => trim($item))
            ->filter()
            ->unique(fn (string $item): string => mb_strtolower($item))
            ->take(8)
            ->values()
            ->all();
    }
}
