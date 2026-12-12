<?php

namespace App\Http\Requests\Admin;

use App\Enums\PageStatus;
use App\Enums\UserRole;
use App\Models\Page;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SavePageRequest extends FormRequest
{
    /**
     * Slugs that would clash with existing application routes.
     *
     * @var array<int, string>
     */
    private array $reservedSlugs = [
        'about',
        'admin',
        'auth',
        'contact',
        'dashboard',
        'email',
        'employer',
        'home',
        'host',
        'housing',
        'jobs',
        'location',
        'login',
        'logout',
        'onboarding',
        'pages',
        'password',
        'register',
        'student',
        'two-factor',
        'verify-email',
    ];

    public function authorize(): bool
    {
        return $this->user()?->role === UserRole::Admin;
    }

    protected function prepareForValidation(): void
    {
        $slug = trim((string) $this->input('slug', ''));

        if ($slug === '' && filled($this->input('title'))) {
            $slug = Str::slug((string) $this->input('title'));
        }

        $this->merge([
            'slug' => Str::lower($slug),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $page = $this->route('page');

        return [
            'title' => ['required', 'string', 'max:255'],
            'slug' => [
                'required',
                'string',
                'max:255',
                'alpha_dash',
                Rule::notIn($this->reservedSlugs),
                Rule::unique('pages', 'slug')->ignore($page instanceof Page ? $page->id : null),
            ],
            'content' => ['required', 'string', 'max:100000'],
            'meta_description' => ['nullable', 'string', 'max:255'],
            'status' => ['required', Rule::enum(PageStatus::class)],
        ];
    }
}
