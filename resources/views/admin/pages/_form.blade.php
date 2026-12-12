<div class="space-y-5">
    <x-input
        name="title"
        :label="__('Title')"
        :value="old('title', $page->title)"
        required
        autofocus
    />

    <x-input
        name="slug"
        :label="__('Slug')"
        :value="old('slug', $page->slug)"
        :hint="__('Public address is /pages/{slug}. Leave blank to generate it from the title. Lowercase letters, numbers, and dashes only.')"
    />

    <div class="grid gap-5 sm:grid-cols-2">
        <x-select name="status" :label="__('Status')" required>
            @foreach ($statuses as $value => $label)
                <option value="{{ $value }}" @selected(old('status', $page->status?->value ?? 'draft') === $value)>{{ $label }}</option>
            @endforeach
        </x-select>
    </div>

    <x-textarea
        name="meta_description"
        :label="__('Meta description')"
        :value="old('meta_description', $page->meta_description)"
        :hint="__('Short summary for search results and link previews (optional).')"
        :rows="2"
        maxlength="255"
    />

    <x-textarea
        name="content"
        :label="__('Page content')"
        :value="old('content', $page->content)"
        :hint="__('Use the editor toolbar to format the page. HTML is cleaned automatically when you save.')"
        :rows="16"
        data-rich-editor
        required
    />

    <div class="flex flex-wrap gap-3">
        <x-button type="submit">
            {{ $page->exists ? __('Update page') : __('Create page') }}
        </x-button>
        <x-button :href="route('admin.pages.index')" variant="secondary">{{ __('Cancel') }}</x-button>

        @if ($page->exists && $page->isPublished())
            <x-button :href="$page->publicUrl()" variant="ghost">{{ __('View public page') }}</x-button>
        @endif
    </div>
</div>
