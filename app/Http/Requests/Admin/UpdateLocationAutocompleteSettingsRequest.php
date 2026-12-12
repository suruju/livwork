<?php

namespace App\Http\Requests\Admin;

use App\Enums\LocationAutocompleteProvider;
use App\Services\Location\LocationAutocompleteSettings;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateLocationAutocompleteSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'provider' => ['required', Rule::enum(LocationAutocompleteProvider::class)],
            'photon_url' => ['nullable', 'url:http,https', 'max:255'],
            'google_api_key' => ['nullable', 'string', 'max:500'],
            'clear_google_api_key' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                if ($this->input('provider') !== LocationAutocompleteProvider::Google->value) {
                    return;
                }

                $hasNewKey = trim((string) $this->input('google_api_key')) !== '';
                $hasStoredKey = app(LocationAutocompleteSettings::class)->hasGoogleApiKey();
                $clearStoredKey = $this->boolean('clear_google_api_key');

                if (! $hasNewKey && (! $hasStoredKey || $clearStoredKey)) {
                    $validator->errors()->add(
                        'google_api_key',
                        __('A Google API key is required when Google Places is selected.'),
                    );
                }
            },
        ];
    }
}
