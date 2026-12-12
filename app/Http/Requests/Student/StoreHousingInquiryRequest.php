<?php

namespace App\Http\Requests\Student;

use App\Models\Property;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreHousingInquiryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isStudent() ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $property = $this->route('property');
        $minimumStay = $property instanceof Property ? max(1, $property->minimum_stay_months) : 1;
        $maximumGuests = $property instanceof Property ? min(10, max(1, $property->max_guests)) : 10;

        return [
            'message' => ['required', 'string', 'max:2000'],
            'move_in_date' => ['required', 'date', 'after_or_equal:today'],
            'stay_months' => ['required', 'integer', 'min:'.$minimumStay, 'max:36'],
            'guests' => ['required', 'integer', 'min:1', 'max:'.$maximumGuests],
        ];
    }
}
