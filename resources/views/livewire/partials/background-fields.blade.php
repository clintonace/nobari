{{--
    Education or work experience rows (Phase 11 addition), for any Livewire
    component using App\Livewire\Concerns\EditsBackground: steps 4 and 5 of
    the Talent Network form and the dashboard's "Education & experience".

    @include('livewire.partials.background-fields', [
        'kind' => 'educations' | 'experiences',
        'prefix' => 'talent',          // id prefix
        'field' => '...',              // classes for inputs and selects
        'label' => '...',              // classes for labels
        'error' => '...',              // classes for error messages
        'optional' => '<span>(optional)</span>',
        'card' => '...',               // classes for one row's box
    ])

    Needs from the component: $educations / $experiences, and the options from
    EditsBackground::backgroundOptions() ($educationCountries, $startYears,
    $endYears, $thisMonth, $maxEducations, $maxExperiences).
--}}
@php
    $rows = $kind === 'educations' ? $educations : $experiences;
    $max = $kind === 'educations' ? $maxEducations : $maxExperiences;
    $invalid = fn (string $key, string $id) => $errors->has($key) ? 'aria-invalid="true" aria-describedby="'.$id.'-error"' : '';
    $remove = 'inline-flex min-h-9 items-center gap-1.5 rounded-md px-2 text-sm font-semibold text-muted hover:bg-fg/5 hover:text-fg focus-visible:outline-2 focus-visible:outline-accent';
    $add = 'inline-flex min-h-11 items-center gap-2 text-sm font-semibold text-accent hover:underline';
@endphp

<div class="space-y-4">
    @error($kind)<p class="{{ $error }}" role="alert">{{ $message }}</p>@enderror

    @foreach ($rows as $i => $row)
        @php($base = "{$prefix}-{$kind}-{$i}")
        <fieldset class="{{ $card }}" wire:key="{{ $kind }}-{{ $i }}">
            <legend class="sr-only">{{ __("talent.background.{$kind}.item", ['number' => $i + 1]) }}</legend>

            <div class="flex items-center justify-between gap-3">
                <p class="text-sm font-semibold text-fg" aria-hidden="true">{{ __("talent.background.{$kind}.item", ['number' => $i + 1]) }}</p>
                <button type="button" wire:click="{{ $kind === 'educations' ? 'removeEducation' : 'removeExperience' }}({{ $i }})" class="{{ $remove }}">
                    <x-line-icon name="x" class="size-4" />
                    {{ __('talent.background.remove') }}
                    <span class="sr-only">{{ __("talent.background.{$kind}.item", ['number' => $i + 1]) }}</span>
                </button>
            </div>

            @if ($kind === 'educations')
                <div class="mt-4 grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="{{ $base }}-qualification" class="{{ $label }}">{{ __('talent.background.fields.qualification') }}</label>
                        <input type="text" id="{{ $base }}-qualification" wire:model="educations.{{ $i }}.qualification" maxlength="150"
                            placeholder="{{ __('talent.background.placeholders.qualification') }}" class="{{ $field }}" {!! $invalid("educations.{$i}.qualification", "{$base}-qualification") !!}>
                        @error("educations.{$i}.qualification")<p id="{{ $base }}-qualification-error" class="{{ $error }}">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="{{ $base }}-field" class="{{ $label }}">{{ __('talent.background.fields.field') }} {!! $optional !!}</label>
                        <input type="text" id="{{ $base }}-field" wire:model="educations.{{ $i }}.field" maxlength="150"
                            placeholder="{{ __('talent.background.placeholders.field') }}" class="{{ $field }}" {!! $invalid("educations.{$i}.field", "{$base}-field") !!}>
                        @error("educations.{$i}.field")<p id="{{ $base }}-field-error" class="{{ $error }}">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div class="mt-5 grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="{{ $base }}-institution" class="{{ $label }}">{{ __('talent.background.fields.institution') }}</label>
                        <input type="text" id="{{ $base }}-institution" wire:model="educations.{{ $i }}.institution" maxlength="150"
                            placeholder="{{ __('talent.background.placeholders.institution') }}" class="{{ $field }}" {!! $invalid("educations.{$i}.institution", "{$base}-institution") !!}>
                        @error("educations.{$i}.institution")<p id="{{ $base }}-institution-error" class="{{ $error }}">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="{{ $base }}-country" class="{{ $label }}">{{ __('talent.background.fields.country') }} {!! $optional !!}</label>
                        <select id="{{ $base }}-country" wire:model="educations.{{ $i }}.country" class="{{ $field }}" {!! $invalid("educations.{$i}.country", "{$base}-country") !!}>
                            <option value="">{{ __('talent.choose') }}</option>
                            @foreach ($educationCountries as $code => $name)
                                <option value="{{ $code }}">{{ $name }}</option>
                            @endforeach
                        </select>
                        @error("educations.{$i}.country")<p id="{{ $base }}-country-error" class="{{ $error }}">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div class="mt-5 grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="{{ $base }}-startYear" class="{{ $label }}">{{ __('talent.background.fields.startYear') }} {!! $optional !!}</label>
                        <select id="{{ $base }}-startYear" wire:model="educations.{{ $i }}.startYear" class="{{ $field }}" {!! $invalid("educations.{$i}.startYear", "{$base}-startYear") !!}>
                            <option value="">{{ __('talent.choose') }}</option>
                            @foreach ($startYears as $year)
                                <option value="{{ $year }}">{{ $year }}</option>
                            @endforeach
                        </select>
                        @error("educations.{$i}.startYear")<p id="{{ $base }}-startYear-error" class="{{ $error }}">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="{{ $base }}-endYear" class="{{ $label }}">{{ __('talent.background.fields.endYear') }} {!! $optional !!}</label>
                        <select id="{{ $base }}-endYear" wire:model="educations.{{ $i }}.endYear" class="{{ $field }}" {!! $invalid("educations.{$i}.endYear", "{$base}-endYear") !!}>
                            <option value="">{{ __('talent.choose') }}</option>
                            @foreach ($endYears as $year)
                                <option value="{{ $year }}">{{ $year }}</option>
                            @endforeach
                        </select>
                        @error("educations.{$i}.endYear")<p id="{{ $base }}-endYear-error" class="{{ $error }}">{{ $message }}</p>@enderror
                    </div>
                </div>
            @else
                <div class="mt-4 grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="{{ $base }}-jobTitle" class="{{ $label }}">{{ __('talent.background.fields.jobTitle') }}</label>
                        <input type="text" id="{{ $base }}-jobTitle" wire:model="experiences.{{ $i }}.jobTitle" maxlength="120" autocomplete="off"
                            class="{{ $field }}" {!! $invalid("experiences.{$i}.jobTitle", "{$base}-jobTitle") !!}>
                        @error("experiences.{$i}.jobTitle")<p id="{{ $base }}-jobTitle-error" class="{{ $error }}">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="{{ $base }}-employer" class="{{ $label }}">{{ __('talent.background.fields.employer') }}</label>
                        <input type="text" id="{{ $base }}-employer" wire:model="experiences.{{ $i }}.employer" maxlength="150" autocomplete="off"
                            class="{{ $field }}" {!! $invalid("experiences.{$i}.employer", "{$base}-employer") !!}>
                        @error("experiences.{$i}.employer")<p id="{{ $base }}-employer-error" class="{{ $error }}">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div class="mt-5 grid gap-5 sm:grid-cols-3">
                    <div>
                        <label for="{{ $base }}-location" class="{{ $label }}">{{ __('talent.background.fields.location') }} {!! $optional !!}</label>
                        <input type="text" id="{{ $base }}-location" wire:model="experiences.{{ $i }}.location" maxlength="120"
                            placeholder="{{ __('talent.background.placeholders.location') }}" class="{{ $field }}" {!! $invalid("experiences.{$i}.location", "{$base}-location") !!}>
                        @error("experiences.{$i}.location")<p id="{{ $base }}-location-error" class="{{ $error }}">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="{{ $base }}-start" class="{{ $label }}">{{ __('talent.background.fields.start') }}</label>
                        <input type="month" id="{{ $base }}-start" wire:model="experiences.{{ $i }}.start" max="{{ $thisMonth }}" placeholder="YYYY-MM"
                            class="{{ $field }}" {!! $invalid("experiences.{$i}.start", "{$base}-start") !!}>
                        @error("experiences.{$i}.start")<p id="{{ $base }}-start-error" class="{{ $error }}">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="{{ $base }}-end" class="{{ $label }}">{{ __('talent.background.fields.end') }}</label>
                        <input type="month" id="{{ $base }}-end" wire:model="experiences.{{ $i }}.end" max="{{ $thisMonth }}" placeholder="YYYY-MM"
                            @disabled($row['current'] ?? false) class="{{ $field }} disabled:opacity-50" {!! $invalid("experiences.{$i}.end", "{$base}-end") !!}>
                        @error("experiences.{$i}.end")<p id="{{ $base }}-end-error" class="{{ $error }}">{{ $message }}</p>@enderror
                        <label class="mt-2 flex min-h-9 items-center gap-2 text-sm text-fg">
                            <input type="checkbox" wire:model.live="experiences.{{ $i }}.current" class="size-4 shrink-0 accent-[var(--accent)]">
                            {{ __('talent.background.fields.current') }}
                        </label>
                    </div>
                </div>

                <div class="mt-5">
                    <label for="{{ $base }}-description" class="{{ $label }}">{{ __('talent.background.fields.description') }} {!! $optional !!}</label>
                    <textarea id="{{ $base }}-description" wire:model="experiences.{{ $i }}.description" rows="3" maxlength="{{ config('talent.background.description_max') }}"
                        placeholder="{{ __('talent.background.placeholders.description') }}" class="{{ $field }}" {!! $invalid("experiences.{$i}.description", "{$base}-description") !!}></textarea>
                    @error("experiences.{$i}.description")<p id="{{ $base }}-description-error" class="{{ $error }}">{{ $message }}</p>@enderror
                </div>
            @endif
        </fieldset>
    @endforeach

    @if ($rows === [])
        <p class="text-sm text-muted">{{ __("talent.background.{$kind}.empty") }}</p>
    @endif

    @if (count($rows) < $max)
        <button type="button" wire:click="{{ $kind === 'educations' ? 'addEducation' : 'addExperience' }}" class="{{ $add }}">
            <x-line-icon name="plus" class="size-4" />
            {{ __("talent.background.{$kind}.add") }}
        </button>
    @else
        <p class="text-sm text-muted">{{ __('talent.background.max', ['max' => $max]) }}</p>
    @endif
</div>
