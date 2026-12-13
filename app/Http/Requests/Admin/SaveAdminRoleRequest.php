<?php

namespace App\Http\Requests\Admin;

use App\Enums\AdminSegment;
use App\Models\AdminRole;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SaveAdminRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canAccessAdminSegment('role_management', 'manage') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $segments = $this->input('segments', []);

        $normalized = [];

        foreach (AdminSegment::cases() as $segment) {
            $level = is_array($segments) ? ($segments[$segment->value] ?? 'none') : 'none';
            $normalized[$segment->value] = in_array($level, AdminSegment::levelValues(), true) ? $level : 'none';
        }

        $this->merge(['segments' => $normalized]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $roleId = $this->route('adminRole')?->id;

        return [
            'name' => ['required', 'string', 'max:120'],
            'slug' => [
                'nullable',
                'string',
                'alpha_dash',
                'max:140',
                Rule::unique('admin_roles', 'slug')->ignore($roleId),
            ],
            'description' => ['nullable', 'string', 'max:500'],
            'segments' => ['required', 'array'],
            'segments.*' => ['string', Rule::in(AdminSegment::levelValues())],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $segments = $this->validated('segments', []);

            $grants = collect($segments)->filter(fn (string $level): bool => $level !== 'none');

            if ($grants->isEmpty()) {
                $validator->errors()->add('segments', __('Grant at least one segment access level before saving this role.'));
            }
        });
    }

    /**
     * @return array{name: string, slug: string, description: ?string, segments: array<string, string>}
     */
    public function roleData(): array
    {
        $validated = $this->validated();

        $slug = filled($validated['slug'] ?? null)
            ? strtolower($validated['slug'])
            : $this->uniqueSlug($validated['name']);

        return [
            'name' => $validated['name'],
            'slug' => $slug,
            'description' => $validated['description'] ?? null,
            'segments' => collect($validated['segments'])
                ->reject(fn (string $level): bool => $level === 'none')
                ->all(),
        ];
    }

    private function uniqueSlug(string $name): string
    {
        $slug = Str::slug($name);
        $slug = $slug !== '' ? $slug : 'role';
        $candidate = $slug;
        $suffix = 2;
        $ignoreId = $this->route('adminRole')?->id;

        while (
            AdminRole::query()
                ->where('slug', $candidate)
                ->when($ignoreId !== null, fn ($query) => $query->whereKeyNot($ignoreId))
                ->exists()
        ) {
            $candidate = $slug.'-'.$suffix++;
        }

        return $candidate;
    }
}
