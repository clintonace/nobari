{{--
    "My profile" (Phase 11, App\Livewire\Account\ProfileForm): the Talent
    Network form's fields and labels, plus the German level, in glass panels.
--}}
@php
    $field = 'dash-input mt-2';
    $label = 'text-sm font-semibold text-fg';
    $error = 'mt-2 text-sm text-red-600 dark:text-red-400';
    $optional = '<span class="font-normal text-muted">('.e(__('talent.optional')).')</span>';
    $invalid = fn (string $name) => $errors->has($name) ? 'aria-invalid="true" aria-describedby="profile-'.$name.'-error"' : '';
    $suggestions = $this->skillSuggestions;
@endphp

<div>
<form wire:submit="save" class="space-y-6" novalidate>
    {{-- About you --}}
    <section class="dash-glass p-6" aria-labelledby="profile-about">
        <h2 id="profile-about" class="text-base font-semibold text-fg">{{ __('talent.steps.about') }}</h2>

        <div class="mt-6 grid gap-6 sm:grid-cols-2">
            <div>
                <label for="profile-name" class="{{ $label }}">{{ __('talent.fields.name') }}</label>
                <input type="text" id="profile-name" wire:model="name" autocomplete="name" maxlength="120" required class="{{ $field }}" {!! $invalid('name') !!}>
                @error('name')<p id="profile-name-error" class="{{ $error }}">{{ $message }}</p>@enderror
            </div>
            <div>
                <p class="{{ $label }}" id="profile-email-label">{{ __('talent.fields.email') }}</p>
                <p class="mt-2 flex min-h-9 items-center rounded-lg border border-dashed border-line px-3 text-sm text-muted" aria-labelledby="profile-email-label">{{ $email }}</p>
                <p class="mt-1 text-xs text-muted">{{ __('account.profile.email_note') }}</p>
            </div>
        </div>

        <div class="mt-6 grid gap-6 sm:grid-cols-[minmax(0,2fr)_minmax(0,3fr)]">
            <div>
                <label for="profile-phoneCountry" class="{{ $label }}">{{ __('talent.fields.phoneCountry') }}</label>
                <select id="profile-phoneCountry" wire:model="phoneCountry" class="{{ $field }}" {!! $invalid('phoneCountry') !!}>
                    @foreach ($callingCodes as $code => $name)
                        <option value="{{ $code }}">{{ $name }}</option>
                    @endforeach
                </select>
                @error('phoneCountry')<p id="profile-phoneCountry-error" class="{{ $error }}">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="profile-phone" class="{{ $label }}">{{ __('talent.fields.phone') }}</label>
                <input type="tel" id="profile-phone" wire:model="phone" autocomplete="tel" maxlength="30" required class="{{ $field }}" {!! $invalid('phone') !!}>
                @error('phone')<p id="profile-phone-error" class="{{ $error }}">{{ $message }}</p>@enderror
            </div>
        </div>

        <div class="mt-6 grid gap-6 sm:grid-cols-3">
            <div>
                <label for="profile-country" class="{{ $label }}">{{ __('talent.fields.country') }}</label>
                <select id="profile-country" wire:model="country" autocomplete="country" required class="{{ $field }}" {!! $invalid('country') !!}>
                    <option value="">{{ __('talent.choose') }}</option>
                    @foreach ($countries as $code => $name)
                        <option value="{{ $code }}">{{ $name }}</option>
                    @endforeach
                </select>
                @error('country')<p id="profile-country-error" class="{{ $error }}">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="profile-city" class="{{ $label }}">{{ __('talent.fields.city') }}</label>
                <input type="text" id="profile-city" wire:model="city" autocomplete="address-level2" maxlength="80" required class="{{ $field }}" {!! $invalid('city') !!}>
                @error('city')<p id="profile-city-error" class="{{ $error }}">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="profile-preferredLocale" class="{{ $label }}">{{ __('talent.fields.preferredLocale') }}</label>
                <select id="profile-preferredLocale" wire:model="preferredLocale" required class="{{ $field }}" {!! $invalid('preferredLocale') !!}>
                    @foreach ($locales as $code => $name)
                        <option value="{{ $code }}">{{ $name }}</option>
                    @endforeach
                </select>
                @error('preferredLocale')<p id="profile-preferredLocale-error" class="{{ $error }}">{{ $message }}</p>@enderror
            </div>
        </div>
    </section>

    {{-- Experience & skills --}}
    <section class="dash-glass p-6" aria-labelledby="profile-experience">
        <h2 id="profile-experience" class="text-base font-semibold text-fg">{{ __('talent.steps.experience') }}</h2>

        <div class="mt-6 grid gap-6 sm:grid-cols-2">
            <div>
                <label for="profile-discipline" class="{{ $label }}">{{ __('talent.fields.discipline') }}</label>
                <select id="profile-discipline" wire:model="discipline" required class="{{ $field }}" {!! $invalid('discipline') !!}>
                    <option value="">{{ __('talent.choose') }}</option>
                    @foreach ($disciplines as $value => $name)
                        <option value="{{ $value }}">{{ $name }}</option>
                    @endforeach
                </select>
                @error('discipline')<p id="profile-discipline-error" class="{{ $error }}">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="profile-experience-level" class="{{ $label }}">{{ __('talent.fields.experience') }}</label>
                <select id="profile-experience-level" wire:model="experience" required class="{{ $field }}" @if ($errors->has('experience')) aria-invalid="true" aria-describedby="profile-experience-error" @endif>
                    <option value="">{{ __('talent.choose') }}</option>
                    @foreach ($experienceLevels as $value => $name)
                        <option value="{{ $value }}">{{ $name }}</option>
                    @endforeach
                </select>
                @error('experience')<p id="profile-experience-error" class="{{ $error }}">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="profile-jobTitle" class="{{ $label }}">{{ __('talent.fields.jobTitle') }}</label>
                <input type="text" id="profile-jobTitle" wire:model="jobTitle" autocomplete="organization-title" maxlength="120" required class="{{ $field }}" {!! $invalid('jobTitle') !!}>
                @error('jobTitle')<p id="profile-jobTitle-error" class="{{ $error }}">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="profile-preferredRole" class="{{ $label }}">{{ __('talent.fields.preferredRole') }} {!! $optional !!}</label>
                <input type="text" id="profile-preferredRole" wire:model="preferredRole" maxlength="120" class="{{ $field }}" {!! $invalid('preferredRole') !!}>
                @error('preferredRole')<p id="profile-preferredRole-error" class="{{ $error }}">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="profile-germanLevel" class="{{ $label }}">{{ __('account.fields.german_level') }} {!! $optional !!}</label>
                <select id="profile-germanLevel" wire:model="germanLevel" class="{{ $field }}" aria-describedby="profile-germanLevel-help" {!! $invalid('germanLevel') !!}>
                    <option value="">{{ __('talent.choose') }}</option>
                    @foreach ($germanLevels as $value => $name)
                        <option value="{{ $value }}">{{ $name }}</option>
                    @endforeach
                </select>
                <p id="profile-germanLevel-help" class="mt-1 text-xs text-muted">{{ __('account.profile.german_help') }}</p>
                @error('germanLevel')<p id="profile-germanLevel-error" class="{{ $error }}">{{ $message }}</p>@enderror
            </div>
        </div>

        {{-- Skills: type-ahead over the approved list; Enter or comma adds what is typed. --}}
        <div class="mt-6" x-data="{ active: -1 }" x-on:click.outside="active = -1">
            <label for="profile-skill-input" class="{{ $label }}">{{ __('talent.fields.skills') }}</label>
            <p id="profile-skills-help" class="mt-1 text-sm text-muted">{{ __('talent.skills_help', ['max' => config('talent.skills.max')]) }}</p>

            @if ($skills !== [])
                <ul class="mt-3 flex flex-wrap gap-2" role="list" aria-label="{{ __('talent.skills_chosen') }}">
                    @foreach ($skills as $index => $skill)
                        <li wire:key="profile-skill-{{ md5($skill) }}" class="inline-flex items-center gap-1 rounded-full border border-accent/40 bg-accent/10 py-1 pr-1 pl-3 text-sm text-fg">
                            {{ $skill }}
                            <button type="button" wire:click="removeSkill({{ $index }})" class="inline-flex size-7 items-center justify-center rounded-full text-muted hover:bg-fg/10 hover:text-fg"
                                aria-label="{{ __('talent.remove_skill', ['skill' => $skill]) }}">
                                <x-line-icon name="x" class="size-4" />
                            </button>
                        </li>
                    @endforeach
                </ul>
            @endif

            <div class="relative">
                <input type="text" id="profile-skill-input" wire:model.live.debounce.250ms="skillQuery" autocomplete="off" maxlength="{{ config('talent.skills.max_length') }}"
                    role="combobox" aria-autocomplete="list" aria-controls="profile-skill-options" aria-expanded="{{ $suggestions !== [] ? 'true' : 'false' }}"
                    x-bind:aria-activedescendant="active >= 0 ? 'profile-skill-option-' + active : null"
                    aria-describedby="profile-skills-help{{ $errors->has('skills') ? ' profile-skills-error' : '' }}"
                    placeholder="{{ __('talent.skills_placeholder') }}" class="{{ $field }}" @error('skills') aria-invalid="true" @enderror
                    x-on:keydown.arrow-down.prevent="active = Math.min(active + 1, {{ count($suggestions) - 1 }})"
                    x-on:keydown.arrow-up.prevent="active = Math.max(active - 1, -1)"
                    x-on:keydown.escape="active = -1"
                    x-on:keydown.enter.prevent="$wire.addSkill(active >= 0 ? $refs.options.children[active].dataset.skill : $el.value); $el.value = ''; active = -1"
                    x-on:keydown.comma.prevent="$wire.addSkill($el.value); $el.value = ''; active = -1">

                <ul id="profile-skill-options" x-ref="options" role="listbox" aria-label="{{ __('talent.skills_suggestions') }}"
                    class="absolute inset-x-0 top-full z-20 mt-1 max-h-64 overflow-auto rounded-md border border-line bg-surface py-1 shadow-lg {{ $suggestions === [] ? 'hidden' : '' }}">
                    @foreach ($suggestions as $index => $suggestion)
                        <li id="profile-skill-option-{{ $index }}" role="option" data-skill="{{ $suggestion }}" wire:key="profile-suggestion-{{ md5($suggestion) }}"
                            x-bind:aria-selected="active === {{ $index }}" x-bind:class="active === {{ $index }} && 'bg-accent/10'"
                            wire:click="addSkill(@js($suggestion))" x-on:mouseenter="active = {{ $index }}"
                            class="flex min-h-11 cursor-pointer items-center px-4 text-fg">
                            {{ $suggestion }}
                        </li>
                    @endforeach
                </ul>
            </div>

            <button type="button" class="mt-3 inline-flex min-h-11 items-center gap-2 text-sm font-semibold text-accent hover:underline"
                x-on:click="const input = document.getElementById('profile-skill-input'); $wire.addSkill(input.value); input.value = ''; input.focus()">
                <x-line-icon name="plus" class="size-4" />
                {{ __('talent.add_skill') }}
            </button>
            @error('skills')<p id="profile-skills-error" class="{{ $error }}">{{ $message }}</p>@enderror
            @error('skills.*')<p class="{{ $error }}">{{ $message }}</p>@enderror
        </div>

        <div class="mt-6 grid gap-6 sm:grid-cols-2">
            <div>
                <label for="profile-arrangement" class="{{ $label }}">{{ __('talent.fields.arrangement') }}</label>
                <select id="profile-arrangement" wire:model="arrangement" required class="{{ $field }}" {!! $invalid('arrangement') !!}>
                    <option value="">{{ __('talent.choose') }}</option>
                    @foreach ($arrangements as $value => $name)
                        <option value="{{ $value }}">{{ $name }}</option>
                    @endforeach
                </select>
                @error('arrangement')<p id="profile-arrangement-error" class="{{ $error }}">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="profile-availability" class="{{ $label }}">{{ __('talent.fields.availability') }}</label>
                <select id="profile-availability" wire:model="availability" required class="{{ $field }}" {!! $invalid('availability') !!}>
                    <option value="">{{ __('talent.choose') }}</option>
                    @foreach ($availabilities as $value => $name)
                        <option value="{{ $value }}">{{ $name }}</option>
                    @endforeach
                </select>
                @error('availability')<p id="profile-availability-error" class="{{ $error }}">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="profile-linkedin" class="{{ $label }}">{{ __('talent.fields.linkedin') }} {!! $optional !!}</label>
                <input type="url" id="profile-linkedin" wire:model="linkedin" maxlength="255" placeholder="https://www.linkedin.com/in/…" class="{{ $field }}" {!! $invalid('linkedin') !!}>
                @error('linkedin')<p id="profile-linkedin-error" class="{{ $error }}">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="profile-portfolio" class="{{ $label }}">{{ __('talent.fields.portfolio') }} {!! $optional !!}</label>
                <input type="url" id="profile-portfolio" wire:model="portfolio" maxlength="255" placeholder="https://" class="{{ $field }}" {!! $invalid('portfolio') !!}>
                @error('portfolio')<p id="profile-portfolio-error" class="{{ $error }}">{{ $message }}</p>@enderror
            </div>
        </div>

        <div class="mt-6">
            <label for="profile-statement" class="{{ $label }}">{{ __('talent.fields.statement') }} {!! $optional !!}</label>
            <textarea id="profile-statement" wire:model="statement" rows="5" maxlength="2000" class="{{ $field }}" {!! $invalid('statement') !!}></textarea>
            @error('statement')<p id="profile-statement-error" class="{{ $error }}">{{ $message }}</p>@enderror
        </div>
    </section>

    <div class="flex flex-wrap items-center gap-4">
        <x-button type="submit" wire:loading.attr="disabled">{{ __('account.profile.save') }}</x-button>
        <p class="text-sm text-fg" role="status" aria-live="polite">
            @if ($saved)
                <span class="inline-flex items-center gap-2"><x-line-icon name="check" class="size-5 text-accent" /> {{ __('account.profile.saved') }}</span>
            @endif
        </p>
    </div>
</form>

@script
<script>
    // Phase 10 rule: after a failed save, focus the first field with an error.
    $wire.on('account-invalid', () => {
        requestAnimationFrame(() => document.querySelector('[aria-invalid="true"]')?.focus())
    })
</script>
@endscript
</div>
