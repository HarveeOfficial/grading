@props(['sections', 'label', 'placeholder', 'selected' => null, 'required' => false])

@php
    $selected = is_scalar($selected) ? (string) $selected : '';
    $selectedSection = $sections->first(fn ($section) => (string) $section->id === $selected);
    $selectedLabel = $selectedSection?->label() ?? $placeholder;
    $sectionsByYear = $sections->groupBy('year_level_id');
@endphp

<div
    class="relative"
    x-data="{
        open: false, activeYear: null, submenuOnLeft: false, selected: @js($selected), selectedLabel: @js($selectedLabel), invalid: false,
        showYear(year, element) {
            const width = window.innerWidth < 640 ? 176 : 224;
            const bounds = element.getBoundingClientRect();
            this.activeYear = year;
            this.submenuOnLeft = bounds.right + width > window.innerWidth && bounds.left >= width;
        }
    }"
    @click.outside="open = false"
    @keydown.escape.stop="open = false; $refs.trigger.focus()"
>
    <x-input-label for="section_id" :value="$label" id="section_id-label" />
    <select id="section_id" name="section_id" @required($required)
        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
        x-model="selected"
        :style="'position: absolute; width: 1px; height: 1px; opacity: 0; pointer-events: none;'"
        :tabindex="-1" :aria-hidden="true"
        @invalid.prevent="invalid = true; open = true; $refs.trigger.focus()">
        <option value="">{{ $placeholder }}</option>
        @foreach ($sectionsByYear as $yearSections)
            <optgroup label="{{ $yearSections->first()->yearLevel->name }}">
                @foreach ($yearSections as $section)
                    <option value="{{ $section->id }}" @selected($selected === (string) $section->id)>{{ $section->label() }}</option>
                @endforeach
            </optgroup>
        @endforeach
    </select>

    <div x-show="true" style="display: none;">
        <button type="button" x-ref="trigger" @click="open = ! open"
            :aria-expanded="open" aria-controls="section_id-menu" aria-labelledby="section_id-label section_id-selected"
            class="mt-1 flex w-full items-center justify-between gap-4 rounded-md border border-gray-300 bg-white px-3 py-2 text-left text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            <span id="section_id-selected" x-text="selectedLabel"></span>
            <span aria-hidden="true">&#9662;</span>
        </button>
        <p x-show="invalid" style="display: none;" role="alert" class="mt-2 text-sm text-red-600">{{ __('Please select a section.') }}</p>
        <div id="section_id-menu" x-show="open" style="display: none;"
            class="absolute left-0 z-50 mt-1 w-40 rounded-md border border-gray-200 bg-white py-1 shadow-lg sm:w-48">
            @unless ($required)
                <button type="button" class="block w-full px-3 py-2 text-left text-sm hover:bg-gray-100 focus:bg-gray-100"
                    @click="selected = ''; selectedLabel = @js($placeholder); invalid = false; open = false; $refs.trigger.focus()">
                    {{ $placeholder }}
                </button>
            @endunless
            @foreach ($sectionsByYear as $yearId => $yearSections)
                <div class="relative" @mouseenter="showYear({{ $yearId }}, $el)">
                    <button type="button" class="flex w-full items-center justify-between gap-4 px-3 py-2 text-left text-sm hover:bg-gray-100 focus:bg-gray-100"
                        @focus="showYear({{ $yearId }}, $el.parentElement)" @click="showYear({{ $yearId }}, $el.parentElement)"
                        :aria-expanded="activeYear === {{ $yearId }}" aria-controls="section_id-year-{{ $yearId }}">
                        {{ $yearSections->first()->yearLevel->name }} <span aria-hidden="true">&#9656;</span>
                    </button>
                    <div id="section_id-year-{{ $yearId }}" x-show="activeYear === {{ $yearId }}" style="display: none;"
                        :class="submenuOnLeft ? 'right-full' : 'left-full'"
                        class="absolute top-0 w-44 max-h-64 overflow-y-auto rounded-md border border-gray-200 bg-white py-1 shadow-lg sm:w-56">
                        @foreach ($yearSections as $section)
                            <button type="button" class="block w-full px-3 py-2 text-left text-sm hover:bg-gray-100 focus:bg-gray-100"
                                @click="selected = @js((string) $section->id); selectedLabel = @js($section->label()); invalid = false; open = false; $refs.trigger.focus()">
                                {{ $section->course->code }} - {{ $section->name }}
                            </button>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
