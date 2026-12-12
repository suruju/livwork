@props([
    'label' => null,
    'name' => 'city',
    'value' => null,
    'hint' => null,
    'countryInput' => null,
])

@php
    $id = $attributes->get('id', $name);
    $hasError = $errors->has($name);
    $describedBy = $hasError ? "{$id}-error" : ($hint ? "{$id}-hint" : null);
    $listId = $id.'-suggestions';
    $border = $hasError
        ? 'border-rose-300 focus:border-rose-500 focus:ring-rose-500/20'
        : 'border-line focus:border-brand-500 focus:ring-brand-500/20';
@endphp

<div
    class="relative space-y-2"
    x-data="cityAutocomplete"
    data-city-autocomplete
    data-search-url="{{ route('location.autocomplete') }}"
    data-resolve-url="{{ route('location.resolve') }}"
    @if ($countryInput)
        data-country-input="{{ $countryInput }}"
    @endif
    x-on:click.outside="close()"
>
    @if ($label)
        <label for="{{ $id }}" class="block text-sm font-medium text-ink">{{ $label }}</label>
    @endif

    <div class="relative">
        <input
            id="{{ $id }}"
            name="{{ $name }}"
            type="text"
            value="{{ old($name, $value) }}"
            autocomplete="off"
            x-ref="input"
            x-model="query"
            x-on:input.debounce.250ms="search()"
            x-on:focus="onFocus()"
            x-on:blur="queueClose()"
            x-on:keydown="onKeydown($event)"
            role="combobox"
            aria-autocomplete="list"
            aria-controls="{{ $listId }}"
            x-bind:aria-expanded="open.toString()"
            x-bind:aria-activedescendant="activeId"
            @if ($hasError)
                aria-invalid="true"
            @endif
            @if ($describedBy)
                aria-describedby="{{ $describedBy }}"
            @endif
            {{ $attributes->except(['id', 'name', 'value'])->merge([
                'class' => 'block w-full rounded-xl border bg-panel px-3.5 py-2.5 text-sm text-ink shadow-sm outline-none transition placeholder:text-ink-muted/50 focus:ring-2 '.$border,
            ]) }}
        >

        <ul
            id="{{ $listId }}"
            x-ref="list"
            x-show="open"
            x-cloak
            x-transition
            role="listbox"
            class="absolute z-50 mt-2 max-h-72 w-full overflow-auto rounded-xl border border-line bg-panel p-1 shadow-popover"
        >
            <template x-for="(suggestion, index) in suggestions" :key="suggestion.id">
                <li
                    :id="'{{ $listId }}-option-' + index"
                    role="option"
                    :aria-selected="activeIndex === index ? 'true' : 'false'"
                    x-bind:class="{ 'bg-panel-strong': activeIndex === index }"
                    x-on:mousedown.prevent="select(suggestion)"
                    x-on:mouseenter="activeIndex = index"
                    class="cursor-pointer rounded-lg px-3 py-2 text-sm text-ink transition hover:bg-panel-strong"
                >
                    <span x-text="suggestion.label"></span>
                </li>
            </template>

            <li x-show="loading" class="px-3 py-2 text-sm text-ink-muted" role="presentation">
                {{ __('Searching cities...') }}
            </li>

            <li
                x-show="! loading && query.trim().length >= 2 && suggestions.length === 0"
                class="px-3 py-2 text-sm text-ink-muted"
                role="presentation"
            >
                {{ __('No city matches. Keep typing or enter it manually.') }}
            </li>
        </ul>
    </div>

    @if ($hasError)
        <p id="{{ $id }}-error" class="text-sm text-rose-600">{{ $errors->first($name) }}</p>
    @elseif ($hint)
        <p id="{{ $id }}-hint" class="text-xs text-ink-muted">{{ $hint }}</p>
    @endif
</div>
