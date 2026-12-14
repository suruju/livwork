<?php

namespace App\Http\Requests\Host;

use App\Models\Property;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StorePropertyImageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isVerifiedHost() ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $maxTotal = (int) config('livwork.property_photos.max_total', 12);

        return [
            'photos' => [
                'required',
                'array',
                'min:1',
                'max:'.(int) config('livwork.property_photos.max_per_upload', 8),
                function (string $attribute, mixed $value, Closure $fail) use ($maxTotal): void {
                    $property = $this->route('property');

                    if ($property instanceof Property && is_array($value)) {
                        $existing = $property->images()->count();

                        if ($existing + count($value) > $maxTotal) {
                            $fail(__('A listing can have at most :count photos. Remove some photos first.', ['count' => $maxTotal]));
                        }
                    }
                },
            ],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:'.(int) config('livwork.property_photos.max_kb', 5120)],
        ];
    }
}
