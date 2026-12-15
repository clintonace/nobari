{{--
    Talent Network form (App\Livewire\TalentRegistration), in a glass panel:
    01 About you → 02 Experience & skills → 03 CV, consent & submit, then
    (Phase 11 addition, optional, after the person is registered)
    04 Education → 05 Work experience (livewire/partials/background-fields).

    Answers are kept in localStorage (see @script below) so a refresh doesn't
    lose them. The CV, the consents and the bot checks are never stored there.

    CV autofill (Phase 7): an optional drop zone at the top of step 1. While the
    CV is read, a hidden element polls checkAutofill(); afterwards required
    fields that are still empty get an amber border (data-attention) and are
    named in a note, so the colour is never the only hint.

    Fill method (Phase 9): above the drop zone the candidate chooses Fill with
    AI, Scan my CV and copy, or Fill in manually (switchable at any time).
    With a finished scan, steps 1 and 2 show the copy panel beside the form
    (partials/cv-copy-panel): the root gets data-split, which also widens the
    form on the join page.

    Phase 11 addition: steps 1-3 register the person (a note says so); step 3
    offers "Submit and continue" (to the optional steps 4 and 5) or "Submit
    and finish later". The copy panel stays on every step once the CV is
    scanned; on steps 4 and 5 it shows the saved CV's scan (SavedCvScan).
--}}
@php
    $field = 'mt-2 block min-h-12 w-full rounded-md border border-line bg-surface px-4 py-3 text-fg placeholder:text-muted/70 '
        .'data-attention:border-amber-500 data-attention:ring-1 data-attention:ring-amber-500/60 '
        .'focus:border-accent focus:outline-2 focus:outline-offset-0 focus:outline-accent aria-[invalid=true]:border-red-600';
    $label = 'text-sm font-semibold text-fg';
    $error = 'mt-2 text-sm text-red-600 dark:text-red-400';
    $optional = '<span class="font-normal text-muted">('.e(__('talent.optional')).')</span>';

    $steps = [
        1 => __('talent.steps.about'),
        2 => __('talent.steps.experience'),
        3 => __('talent.steps.submit'),
        4 => __('talent.steps.education'),
        5 => __('talent.steps.work'),
    ];
    $registered = $registeredId !== null;
    $optionalSteps = [4, 5];
    $action = match (true) {
        $step === 5 => 'finish',
        $step === 4 => 'saveEducation',
        $step === 3 => 'submit',
        default => 'next',
    };
    $openRoles = $this->openRoles;
    $roleTitle = $role !== '' ? ($openRoles[$role] ?? null) : null;

    // aria-invalid + aria-describedby for a field with an error.
    $invalid = fn (string $name) => $errors->has($name)
        ? 'aria-invalid="true" aria-describedby="talent-'.$name.'-error"'
        : '';

    // A required field the CV did not fill in (CV autofill).
    $attention = fn (string $name) => in_array($name, $missing, true) && ! $errors->has($name) ? 'data-attention' : '';
    $missingNote = $missing !== []
        ? __('talent.autofill.missing', ['fields' => collect($missing)->map(fn (string $name) => __("talent.fields.{$name}"))->join(', ')])
        : null;
    $cvAccept = '.pdf,application/pdf';
    $cvMb = (int) (config('talent.cv.max_kb') / 1024);
    $methodIcons = ['ai' => 'sparkles', 'scanner' => 'scan', 'manual' => 'pencil'];
    $methodColumns = ['sm:grid-cols-1', 'sm:grid-cols-1', 'sm:grid-cols-2', 'sm:grid-cols-3'][count($fillMethods)];
@endphp

<div @if ($split) data-split @endif class="{{ $split ? 'lg:grid lg:grid-cols-[minmax(0,45fr)_minmax(0,55fr)] lg:items-start lg:gap-6' : '' }}">
@if ($split)
    {{-- After Submit the contact chips have nothing to fill in. --}}
    @include('livewire.partials.cv-copy-panel', ['scan' => $scan, 'contactChips' => $registeredId === null])
@endif

<div class="glass p-5 sm:p-8" id="talent-form">
    {{-- Step counter and progress line --}}
    <div class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1">
        <p class="label-mono text-accent">{{ __('talent.step_counter', ['current' => $step, 'total' => count($steps)]) }}</p>
        <p class="text-sm text-muted">{{ $registered ? __('talent.background.optional_note') : __('talent.draft_note') }}</p>
    </div>
    <div class="mt-3 h-1 overflow-hidden rounded-full bg-line" role="progressbar"
        aria-label="{{ __('talent.progress_label') }}" aria-valuemin="1" aria-valuemax="{{ count($steps) }}" aria-valuenow="{{ $step }}"
        aria-valuetext="{{ __('talent.step_counter', ['current' => $step, 'total' => count($steps)]) }}: {{ $steps[$step] }}">
        <div class="h-full rounded-full bg-accent transition-[width] duration-300 ease-out motion-reduce:transition-none" style="width: {{ round($step / count($steps) * 100, 2) }}%"></div>
    </div>
    <ol class="mt-4 grid grid-cols-5 gap-2 text-xs sm:gap-3 sm:text-sm" role="list">
        @foreach ($steps as $number => $name)
            <li class="{{ $number === $step ? 'text-fg font-semibold' : 'text-muted' }}" @if ($number === $step) aria-current="step" @endif>
                <span class="label-mono {{ $number <= $step ? 'text-accent' : '' }}">
                    0{{ $number }}
                    @if ($registered && $number <= 3)
                        <x-line-icon name="check" class="inline size-3.5" />
                    @endif
                </span>
                <span class="mt-1 block leading-snug">{{ $name }}</span>
                @if (in_array($number, $optionalSteps, true))
                    <span class="block text-[0.6875rem] font-normal text-muted">{{ __('talent.optional') }}</span>
                @endif
            </li>
        @endforeach
    </ol>

    {{-- Phase 11 addition: only steps 1 to 3 are needed to register. --}}
    @unless ($registered)
        <p class="mt-6 flex gap-3 rounded-md border border-line bg-surface/60 p-4 text-sm leading-relaxed text-fg">
            <x-line-icon name="check" class="mt-0.5 size-5 shrink-0 text-accent" />
            <span>{{ __('talent.register_note') }}</span>
        </p>
    @endunless

    {{-- Registered: steps 4 and 5 are optional additions to the profile. --}}
    @if ($registered)
        <div class="mt-8 flex gap-3 rounded-md border border-accent/40 bg-accent/10 p-4" role="status">
            <x-line-icon name="check" class="mt-0.5 size-5 shrink-0 text-accent" />
            <div class="text-sm leading-relaxed text-fg">
                <p class="font-semibold">{{ __('talent.background.registered_title') }}</p>
                <p class="mt-1">{{ __('talent.background.registered_text') }}</p>
            </div>
        </div>
    @endif

    <form wire:submit="{{ $action }}" class="mt-8" novalidate>
        <h2 class="text-xl font-semibold text-fg focus:outline-none" tabindex="-1" data-step-heading>{{ $steps[$step] }}</h2>

        @error('form')
            <p class="mt-4 rounded-md border border-red-600/40 bg-red-600/10 p-4 text-sm text-fg" role="alert">{{ $message }}</p>
        @enderror

        {{-- CV scanner: keep checking while the CV is scanned, whichever step is open. --}}
        @if ($scanState === 'scanning')
            <div wire:poll.{{ (int) config('talent.scanner.poll_seconds') }}s="checkScan" wire:key="talent-scan-poll" hidden></div>
        @endif

        {{-- Mobile: opens the copy panel as a bottom sheet (it sits beside the form on desktop). --}}
        @if ($split)
            <button type="button" id="talent-view-cv" data-keep-target x-data x-on:click="$dispatch('talent-open-cv')" aria-controls="talent-cv-panel"
                class="fixed right-4 bottom-4 z-30 inline-flex min-h-12 items-center gap-2 rounded-full bg-accent px-5 font-semibold text-accent-contrast shadow-lg focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent lg:hidden">
                <x-line-icon name="file-text" class="size-5" />
                {{ __('talent.scanner.view_cv') }}
            </button>
        @endif

        {{-- CV autofill: keep checking while the CV is read, whichever step is open. --}}
        @if ($autofillState === 'reading')
            <div wire:poll.{{ (int) config('talent.autofill.poll_seconds') }}s="checkAutofill" wire:key="talent-autofill-poll" hidden></div>
            @if ($step > 1)
                <p class="mt-4 flex items-center gap-2 text-sm text-muted" role="status">
                    <x-line-icon name="clock" class="size-4 shrink-0 text-accent" />
                    {{ __('talent.autofill.still_reading') }}
                </p>
            @endif
        @endif

        @if ($step === 2 && $missingNote)
            <p class="mt-4 rounded-md border border-amber-500/50 bg-amber-500/10 px-4 py-3 text-sm text-fg" role="status">{{ $missingNote }}</p>
        @endif

        {{-- ============================== Step 1: About you ============================== --}}
        @if ($step === 1)
            <div class="mt-6 space-y-6" wire:key="talent-step-1">
                {{-- ============ How to fill in the form, and the CV for it (optional) ============ --}}
                @if (count($fillMethods) > 1)
                    <section class="space-y-4" aria-labelledby="talent-fill-legend">
                        <fieldset>
                            <legend id="talent-fill-legend" class="{{ $label }}">{{ __('talent.fill.legend') }}</legend>
                            <div class="mt-2 grid gap-3 {{ $methodColumns }}">
                                @foreach ($fillMethods as $method)
                                    <label wire:key="fill-method-{{ $method }}" class="flex cursor-pointer flex-col gap-1.5 rounded-md border border-line bg-surface p-4 transition-colors duration-150 hover:border-accent has-[:checked]:border-accent has-[:checked]:bg-accent/10 has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-accent">
                                        <span class="flex items-center gap-2 font-semibold text-fg">
                                            <input type="radio" name="talent-fill-method" wire:model.live="fillMethod" value="{{ $method }}" class="size-4 shrink-0 accent-accent" aria-describedby="talent-fill-{{ $method }}-help">
                                            <x-line-icon :name="$methodIcons[$method]" class="size-5 text-accent" />
                                            {{ __("talent.fill.methods.{$method}.title") }}
                                        </span>
                                        <span id="talent-fill-{{ $method }}-help" class="text-sm text-muted">{{ __("talent.fill.methods.{$method}.help") }}</span>
                                    </label>
                                @endforeach
                            </div>
                            <p class="mt-2 text-sm text-muted">{{ __('talent.fill.switch_note') }}</p>
                        </fieldset>

                        @if ($cvToken === null && $fillMethod !== 'manual')
                            {{-- A dashed drop zone; the file input covers it, so clicking and dropping both work.
                                 The upload bar lives inside it: the zone is replaced once the upload is done. --}}
                            @php($zone = $fillMethod === 'scanner' ? 'scanner' : 'autofill')
                            <div wire:key="talent-autofill-idle" x-data="{ uploading: false, progress: 0 }"
                                x-on:livewire-upload-start="uploading = true; progress = 0"
                                x-on:livewire-upload-finish="uploading = false"
                                x-on:livewire-upload-cancel="uploading = false"
                                x-on:livewire-upload-error="uploading = false"
                                x-on:livewire-upload-progress="progress = $event.detail.progress">
                            <div class="relative flex flex-col items-center justify-center gap-2 rounded-lg border-2 border-dashed border-line bg-surface/60 px-6 py-7 text-center transition-colors duration-200 hover:border-accent focus-within:border-accent focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-accent {{ $errors->has('autofillFile') ? 'border-red-600' : '' }}">
                                <input type="file" id="talent-autofill" wire:model="autofillFile" accept="{{ $cvAccept }}"
                                    class="absolute inset-0 size-full cursor-pointer opacity-0" aria-labelledby="talent-autofill-title"
                                    aria-describedby="talent-autofill-help{{ $errors->has('autofillFile') ? ' talent-autofillFile-error' : '' }}" @error('autofillFile') aria-invalid="true" @enderror>
                                <x-line-icon name="upload" class="size-7 text-accent" />
                                <p id="talent-autofill-title" class="max-w-md font-semibold text-fg">{{ __("talent.{$zone}.title") }}</p>
                                <p id="talent-autofill-help" class="max-w-md text-sm text-muted">{{ __("talent.{$zone}.help", ['size' => $cvMb]) }}</p>
                            </div>
                            <div x-show="uploading" x-cloak class="mt-3 h-1 overflow-hidden rounded-full bg-line" role="progressbar" aria-label="{{ __('talent.autofill.uploading') }}" aria-valuemin="0" aria-valuemax="100" x-bind:aria-valuenow="progress">
                                <div class="h-full bg-accent" x-bind:style="'width: ' + progress + '%'"></div>
                            </div>
                            </div>
                        @elseif ($cvToken !== null && $fillMethod === 'ai' && $autofillState === 'reading')
                            @php($percent = ['queued' => 15, 'reading' => 40, 'analysing' => 70][$autofillStage] ?? 15)
                            <div class="rounded-lg border border-line bg-surface/60 p-5" role="status" aria-live="polite">
                                <h3 id="talent-autofill-title" class="sr-only">{{ __('talent.autofill.progress_label') }}</h3>
                                <p class="flex items-center gap-3 font-semibold text-fg">
                                    <x-line-icon name="file-text" class="size-5 shrink-0 text-accent" />
                                    <span class="min-w-0 break-words">{{ $temporaryCv?->originalName() }}</span>
                                </p>
                                <p class="mt-3 text-sm text-fg">{{ __("talent.autofill.stages.{$autofillStage}") }}</p>
                                <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-line" role="progressbar" aria-label="{{ __('talent.autofill.progress_label') }}"
                                    aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $percent }}">
                                    <div class="h-full rounded-full bg-accent transition-[width] duration-700 ease-out motion-safe:animate-pulse motion-reduce:transition-none" style="width: {{ $percent }}%"></div>
                                </div>
                                <p class="mt-2 text-sm text-muted">{{ __('talent.autofill.wait', ['seconds' => (int) config('talent.autofill.give_up_seconds')]) }}</p>
                            </div>
                        @elseif ($cvToken !== null && $fillMethod === 'ai' && $autofillState !== '')
                            @php($succeeded = $autofillState === 'done')
                            <div class="rounded-lg border p-5 {{ $succeeded ? 'border-accent/50 bg-accent/10' : 'border-amber-500/50 bg-amber-500/10' }}" role="status">
                                <div class="flex items-start gap-3">
                                    <x-line-icon :name="$succeeded ? 'check' : 'file-text'" class="mt-0.5 size-5 shrink-0 text-accent" />
                                    <div class="min-w-0 flex-1 space-y-1">
                                        <h3 id="talent-autofill-title" class="font-semibold text-fg">
                                            @if ($succeeded)
                                                {{ trans_choice('talent.autofill.done', count(array_diff(array_keys($autofilled), ['phoneCountry']))) }}
                                            @elseif ($autofillState === 'partial')
                                                {{ __('talent.autofill.partial') }}
                                            @else
                                                {{ __('talent.autofill.failures.'.($autofillError ?: 'failed')) }}
                                            @endif
                                        </h3>
                                        @if ($missingNote)
                                            <p class="text-sm text-fg">{{ $missingNote }}</p>
                                        @endif
                                        @if ($temporaryCv)
                                            <p class="break-words text-sm text-muted">{{ __('talent.autofill.kept', ['name' => $temporaryCv->originalName()]) }}</p>
                                        @endif
                                    </div>
                                </div>
                                <div class="pl-8">@include('livewire.partials.cv-upload-actions')</div>
                            </div>
                        @elseif ($cvToken !== null && $fillMethod === 'scanner' && $scanState === 'scanning')
                            <div class="rounded-lg border border-line bg-surface/60 p-5" role="status" aria-live="polite">
                                <h3 id="talent-autofill-title" class="sr-only">{{ __('talent.scanner.scanning') }}</h3>
                                <p class="flex items-center gap-3 font-semibold text-fg">
                                    <x-line-icon name="scan" class="size-5 shrink-0 text-accent" />
                                    <span class="min-w-0 break-words">{{ $temporaryCv?->originalName() }}</span>
                                </p>
                                <p class="mt-3 text-sm text-fg">{{ __('talent.scanner.scanning') }}</p>
                                <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-line" aria-hidden="true">
                                    <div class="h-full w-1/2 rounded-full bg-accent motion-safe:animate-pulse"></div>
                                </div>
                                <p class="mt-2 text-sm text-muted">{{ __('talent.scanner.scanning_wait') }}</p>
                            </div>
                        @elseif ($cvToken !== null && $fillMethod === 'scanner' && $scan)
                            <div class="rounded-lg border border-accent/50 bg-accent/10 p-5" role="status">
                                <div class="flex items-start gap-3">
                                    <x-line-icon name="check" class="mt-0.5 size-5 shrink-0 text-accent" />
                                    <div class="min-w-0 flex-1 space-y-1">
                                        <h3 id="talent-autofill-title" class="font-semibold text-fg">{{ __('talent.scanner.ready') }}</h3>
                                        <p class="break-words text-sm text-muted">{{ __('talent.autofill.kept', ['name' => $temporaryCv?->originalName()]) }}</p>
                                    </div>
                                </div>
                                <div class="pl-8">@include('livewire.partials.cv-upload-actions')</div>
                            </div>
                        @elseif ($cvToken !== null && $fillMethod === 'scanner')
                            <div class="rounded-lg border border-amber-500/50 bg-amber-500/10 p-5" role="status">
                                <div class="flex items-start gap-3">
                                    <x-line-icon name="file-text" class="mt-0.5 size-5 shrink-0 text-accent" />
                                    <div class="min-w-0 flex-1 space-y-1">
                                        <h3 id="talent-autofill-title" class="font-semibold text-fg">{{ __('talent.scanner.failures.'.($scanError ?: 'failed')) }}</h3>
                                        <p class="text-sm text-fg">{{ __('talent.scanner.failure_help') }}</p>
                                    </div>
                                </div>
                                <div class="flex flex-wrap items-center gap-x-6 pl-8">
                                    @if (! in_array($scanError, ['password_protected', 'unreadable'], true))
                                        <button type="button" wire:click="retryScan" class="mt-2 min-h-11 text-sm font-semibold text-accent hover:underline focus-visible:outline-2 focus-visible:outline-accent">
                                            {{ __('talent.scanner.try_again') }}
                                        </button>
                                    @endif
                                    @include('livewire.partials.cv-upload-actions')
                                </div>
                            </div>
                        @elseif ($cvToken !== null && $temporaryCv)
                            {{-- Filling in by hand: the CV uploaded earlier is still their CV --}}
                            <div class="rounded-lg border border-line bg-surface/60 p-5">
                                <p class="flex items-start gap-3 text-sm text-fg">
                                    <x-line-icon name="file-text" class="size-5 shrink-0 text-accent" />
                                    <span id="talent-autofill-title" class="min-w-0 break-words">{{ __('talent.autofill.kept', ['name' => $temporaryCv->originalName()]) }}</span>
                                </p>
                                <div class="pl-8">@include('livewire.partials.cv-upload-actions')</div>
                            </div>
                        @endif

                        @error('autofillFile')<p id="talent-autofillFile-error" class="{{ $error }}" role="alert">{{ $message }}</p>@enderror
                    </section>
                @endif
                @if ($openRoles !== [])
                    <div>
                        <label for="talent-role" class="{{ $label }}">{{ __('talent.fields.role') }}</label>
                        <select id="talent-role" wire:model.live="role" class="{{ $field }}" {!! $invalid('role') !!}>
                            <option value="">{{ __('talent.no_role') }}</option>
                            @foreach ($openRoles as $slug => $title)
                                <option value="{{ $slug }}">{{ $title }}</option>
                            @endforeach
                        </select>
                        @error('role')<p id="talent-role-error" class="{{ $error }}">{{ $message }}</p>@enderror
                    </div>
                @endif

                <div class="grid gap-6 sm:grid-cols-2">
                    <div>
                        <label for="talent-name" class="{{ $label }}">{{ __('talent.fields.name') }}</label>
                        <input type="text" id="talent-name" wire:model.live.blur="name" autocomplete="name" maxlength="120" required class="{{ $field }}" {!! $invalid('name') !!} {!! $attention('name') !!}>
                        @error('name')<p id="talent-name-error" class="{{ $error }}">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="talent-email" class="{{ $label }}">{{ __('talent.fields.email') }}</label>
                        <input type="email" id="talent-email" wire:model.live.blur="email" autocomplete="email" inputmode="email" maxlength="190" required class="{{ $field }}" {!! $invalid('email') !!} {!! $attention('email') !!}>
                        @error('email')<p id="talent-email-error" class="{{ $error }}">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div class="grid gap-6 sm:grid-cols-2">
                    <div>
                        <label for="talent-country" class="{{ $label }}">{{ __('talent.fields.country') }}</label>
                        <select id="talent-country" wire:model.live="country" autocomplete="country" required class="{{ $field }}" {!! $invalid('country') !!} {!! $attention('country') !!}>
                            <option value="">{{ __('talent.choose') }}</option>
                            @foreach ($countries as $code => $name)
                                <option value="{{ $code }}">{{ $name }}</option>
                            @endforeach
                        </select>
                        @error('country')<p id="talent-country-error" class="{{ $error }}">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="talent-city" class="{{ $label }}">{{ __('talent.fields.city') }}</label>
                        <input type="text" id="talent-city" wire:model.live.blur="city" autocomplete="address-level2" maxlength="80" required class="{{ $field }}" {!! $invalid('city') !!} {!! $attention('city') !!}>
                        @error('city')<p id="talent-city-error" class="{{ $error }}">{{ $message }}</p>@enderror
                    </div>
                </div>

                <fieldset>
                    <legend class="{{ $label }}">{{ __('talent.fields.phone') }}</legend>
                    <div class="grid gap-3 sm:grid-cols-[minmax(0,15rem)_1fr]">
                        <div>
                            <label for="talent-phone-country" class="sr-only">{{ __('talent.fields.phoneCountry') }}</label>
                            <select id="talent-phone-country" wire:model.live="phoneCountry" autocomplete="tel-country-code" class="{{ $field }}" {!! $invalid('phoneCountry') !!}>
                                @foreach ($callingCodes as $code => $name)
                                    <option value="{{ $code }}">{{ $name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="talent-phone" class="sr-only">{{ __('talent.fields.phone') }}</label>
                            <input type="tel" id="talent-phone" wire:model.live.blur="phone" autocomplete="tel-national" inputmode="tel" maxlength="30" required
                                placeholder="{{ __('talent.phone_placeholder') }}" class="{{ $field }}" aria-describedby="talent-phone-help{{ $errors->has('phone') ? ' talent-phone-error' : '' }}" @error('phone') aria-invalid="true" @enderror {!! $attention('phone') !!}>
                        </div>
                    </div>
                    <p id="talent-phone-help" class="mt-2 text-sm text-muted">{{ __('talent.phone_help') }}</p>
                    @error('phoneCountry')<p id="talent-phoneCountry-error" class="{{ $error }}">{{ $message }}</p>@enderror
                    @error('phone')<p id="talent-phone-error" class="{{ $error }}">{{ $message }}</p>@enderror
                </fieldset>

                <fieldset>
                    <legend class="{{ $label }}">{{ __('talent.fields.preferredLocale') }}</legend>
                    <div class="mt-2 flex flex-wrap gap-3">
                        @foreach ($locales as $code => $name)
                            <label class="flex min-h-12 cursor-pointer items-center gap-3 rounded-md border border-line bg-surface px-4 has-[:checked]:border-accent has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-accent">
                                <input type="radio" wire:model.live="preferredLocale" value="{{ $code }}" class="size-4 accent-accent">
                                <span class="text-fg">{{ $name }}</span>
                            </label>
                        @endforeach
                    </div>
                    @error('preferredLocale')<p id="talent-preferredLocale-error" class="{{ $error }}">{{ $message }}</p>@enderror
                </fieldset>
            </div>
        @endif

        {{-- ========================= Step 2: Experience & skills ========================= --}}
        @if ($step === 2)
            <div class="mt-6 space-y-6" wire:key="talent-step-2">
                <div class="grid gap-6 sm:grid-cols-2">
                    <div>
                        <label for="talent-discipline" class="{{ $label }}">{{ __('talent.fields.discipline') }}</label>
                        <select id="talent-discipline" wire:model.live="discipline" required class="{{ $field }}" {!! $invalid('discipline') !!} {!! $attention('discipline') !!}>
                            <option value="">{{ __('talent.choose') }}</option>
                            @foreach ($disciplines as $value => $name)
                                <option value="{{ $value }}">{{ $name }}</option>
                            @endforeach
                        </select>
                        @error('discipline')<p id="talent-discipline-error" class="{{ $error }}">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="talent-experience" class="{{ $label }}">{{ __('talent.fields.experience') }}</label>
                        <select id="talent-experience" wire:model.live="experience" required class="{{ $field }}" {!! $invalid('experience') !!} {!! $attention('experience') !!}>
                            <option value="">{{ __('talent.choose') }}</option>
                            @foreach ($experienceLevels as $value => $name)
                                <option value="{{ $value }}">{{ $name }}</option>
                            @endforeach
                        </select>
                        @error('experience')<p id="talent-experience-error" class="{{ $error }}">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div class="grid gap-6 sm:grid-cols-2">
                    <div>
                        <label for="talent-jobTitle" class="{{ $label }}">{{ __('talent.fields.jobTitle') }}</label>
                        <input type="text" id="talent-jobTitle" wire:model.live.blur="jobTitle" autocomplete="organization-title" maxlength="120" required class="{{ $field }}" {!! $invalid('jobTitle') !!} {!! $attention('jobTitle') !!}>
                        @error('jobTitle')<p id="talent-jobTitle-error" class="{{ $error }}">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="talent-preferredRole" class="{{ $label }}">{{ __('talent.fields.preferredRole') }} {!! $optional !!}</label>
                        <input type="text" id="talent-preferredRole" wire:model.live.blur="preferredRole" maxlength="120" placeholder="{{ __('talent.preferred_role_placeholder') }}" class="{{ $field }}" {!! $invalid('preferredRole') !!}>
                        @error('preferredRole')<p id="talent-preferredRole-error" class="{{ $error }}">{{ $message }}</p>@enderror
                    </div>
                </div>

                {{-- Skills: type-ahead over the approved list; Enter or comma adds what is typed. --}}
                @php($suggestions = $this->skillSuggestions)
                <div x-data="{ active: -1 }" x-on:click.outside="active = -1">
                    <label for="talent-skill-input" class="{{ $label }}">{{ __('talent.fields.skills') }}</label>
                    <p id="talent-skills-help" class="mt-1 text-sm text-muted">{{ __('talent.skills_help', ['max' => config('talent.skills.max')]) }}</p>

                    @if ($skills !== [])
                        <ul class="mt-3 flex flex-wrap gap-2" role="list" aria-label="{{ __('talent.skills_chosen') }}">
                            @foreach ($skills as $index => $skill)
                                <li wire:key="skill-{{ md5($skill) }}" class="inline-flex items-center gap-1 rounded-full border border-accent/40 bg-accent/10 py-1 pr-1 pl-3 text-sm text-fg">
                                    {{ $skill }}
                                    <button type="button" wire:click="removeSkill({{ $index }})" class="inline-flex size-7 items-center justify-center rounded-full text-muted hover:bg-fg/10 hover:text-fg focus-visible:outline-2 focus-visible:outline-accent"
                                        aria-label="{{ __('talent.remove_skill', ['skill' => $skill]) }}">
                                        <x-line-icon name="x" class="size-4" />
                                    </button>
                                </li>
                            @endforeach
                        </ul>
                    @endif

                    <div class="relative">
                        <input type="text" id="talent-skill-input" wire:model.live.debounce.250ms="skillQuery" autocomplete="off" maxlength="{{ config('talent.skills.max_length') }}"
                            role="combobox" aria-autocomplete="list" aria-controls="talent-skill-options" aria-expanded="{{ $suggestions !== [] ? 'true' : 'false' }}"
                            x-bind:aria-activedescendant="active >= 0 ? 'talent-skill-option-' + active : null"
                            aria-describedby="talent-skills-help{{ $errors->has('skills') ? ' talent-skills-error' : '' }}"
                            placeholder="{{ __('talent.skills_placeholder') }}" class="{{ $field }}" @error('skills') aria-invalid="true" @enderror {!! $attention('skills') !!}
                            x-on:keydown.arrow-down.prevent="active = Math.min(active + 1, {{ count($suggestions) - 1 }})"
                            x-on:keydown.arrow-up.prevent="active = Math.max(active - 1, -1)"
                            x-on:keydown.escape="active = -1"
                            x-on:keydown.enter.prevent="$wire.addSkill(active >= 0 ? $refs.options.children[active].dataset.skill : $el.value); $el.value = ''; active = -1"
                            x-on:keydown.comma.prevent="$wire.addSkill($el.value); $el.value = ''; active = -1">

                        <ul id="talent-skill-options" x-ref="options" role="listbox" aria-label="{{ __('talent.skills_suggestions') }}"
                            class="absolute inset-x-0 top-full z-20 mt-1 max-h-64 overflow-auto rounded-md border border-line bg-surface py-1 shadow-lg {{ $suggestions === [] ? 'hidden' : '' }}">
                            @foreach ($suggestions as $index => $suggestion)
                                <li id="talent-skill-option-{{ $index }}" role="option" data-skill="{{ $suggestion }}" wire:key="suggestion-{{ md5($suggestion) }}"
                                    x-bind:aria-selected="active === {{ $index }}" x-bind:class="active === {{ $index }} && 'bg-accent/10'"
                                    wire:click="addSkill(@js($suggestion))" x-on:mouseenter="active = {{ $index }}"
                                    class="flex min-h-11 cursor-pointer items-center px-4 text-fg">
                                    {{ $suggestion }}
                                </li>
                            @endforeach
                        </ul>
                    </div>

                    <button type="button" class="mt-3 inline-flex min-h-11 items-center gap-2 text-sm font-semibold text-accent hover:underline disabled:opacity-50"
                        x-on:click="const input = document.getElementById('talent-skill-input'); $wire.addSkill(input.value); input.value = ''; input.focus()">
                        <x-line-icon name="plus" class="size-4" />
                        {{ __('talent.add_skill') }}
                    </button>
                    @error('skills')<p id="talent-skills-error" class="{{ $error }}">{{ $message }}</p>@enderror
                    @error('skills.*')<p class="{{ $error }}">{{ $message }}</p>@enderror
                </div>

                <div class="grid gap-6 sm:grid-cols-2">
                    <div>
                        <label for="talent-arrangement" class="{{ $label }}">{{ __('talent.fields.arrangement') }}</label>
                        <select id="talent-arrangement" wire:model.live="arrangement" required class="{{ $field }}" {!! $invalid('arrangement') !!} {!! $attention('arrangement') !!}>
                            <option value="">{{ __('talent.choose') }}</option>
                            @foreach ($arrangements as $value => $name)
                                <option value="{{ $value }}">{{ $name }}</option>
                            @endforeach
                        </select>
                        @error('arrangement')<p id="talent-arrangement-error" class="{{ $error }}">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="talent-availability" class="{{ $label }}">{{ __('talent.fields.availability') }}</label>
                        <select id="talent-availability" wire:model.live="availability" required class="{{ $field }}" {!! $invalid('availability') !!} {!! $attention('availability') !!}>
                            <option value="">{{ __('talent.choose') }}</option>
                            @foreach ($availabilities as $value => $name)
                                <option value="{{ $value }}">{{ $name }}</option>
                            @endforeach
                        </select>
                        @error('availability')<p id="talent-availability-error" class="{{ $error }}">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div class="grid gap-6 sm:grid-cols-2">
                    <div>
                        <label for="talent-linkedin" class="{{ $label }}">{{ __('talent.fields.linkedin') }} {!! $optional !!}</label>
                        <input type="url" id="talent-linkedin" wire:model.live.blur="linkedin" inputmode="url" maxlength="255" placeholder="https://www.linkedin.com/in/…" class="{{ $field }}" {!! $invalid('linkedin') !!}>
                        @error('linkedin')<p id="talent-linkedin-error" class="{{ $error }}">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="talent-portfolio" class="{{ $label }}">{{ __('talent.fields.portfolio') }} {!! $optional !!}</label>
                        <input type="url" id="talent-portfolio" wire:model.live.blur="portfolio" inputmode="url" maxlength="255" placeholder="https://" class="{{ $field }}" {!! $invalid('portfolio') !!}>
                        @error('portfolio')<p id="talent-portfolio-error" class="{{ $error }}">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div x-data="{ length: $wire.statement.length }">
                    <label for="talent-statement" class="{{ $label }}">{{ __('talent.fields.statement') }} {!! $optional !!}</label>
                    <textarea id="talent-statement" wire:model.live.blur="statement" rows="5" maxlength="2000" x-on:input="length = $el.value.length"
                        placeholder="{{ __('talent.statement_placeholder') }}" class="{{ $field }}" aria-describedby="talent-statement-count{{ $errors->has('statement') ? ' talent-statement-error' : '' }}" @error('statement') aria-invalid="true" @enderror></textarea>
                    <p id="talent-statement-count" class="mt-2 text-right text-xs text-muted"><span x-text="length">{{ mb_strlen($statement) }}</span> / 2000</p>
                    @error('statement')<p id="talent-statement-error" class="{{ $error }}">{{ $message }}</p>@enderror
                </div>
            </div>
        @endif

        {{-- ======================== Step 3: CV, consent & submit ========================= --}}
        @if ($step === 3)
            <div class="mt-6 space-y-8" wire:key="talent-step-3">
                @if ($roleTitle)
                    <p class="rounded-md border border-line bg-surface px-4 py-3 text-sm text-fg">
                        {{ __('talent.applying_for', ['role' => $roleTitle]) }}
                    </p>
                @endif

                {{-- CV: a dashed drop zone. The file input covers it, so clicking and dropping both work. --}}
                <div x-data="{ uploading: false, progress: 0 }"
                    x-on:livewire-upload-start="uploading = true; progress = 0"
                    x-on:livewire-upload-finish="uploading = false"
                    x-on:livewire-upload-cancel="uploading = false"
                    x-on:livewire-upload-error="uploading = false"
                    x-on:livewire-upload-progress="progress = $event.detail.progress">
                    <p id="talent-cv-label" class="{{ $label }}">{{ __('talent.fields.cv') }}</p>
                    <div class="relative mt-2 flex min-h-40 flex-col items-center justify-center gap-3 rounded-lg border-2 border-dashed border-line bg-surface/60 px-6 py-8 text-center transition-colors duration-200 hover:border-accent focus-within:border-accent focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-accent {{ $errors->has('cv') ? 'border-red-600' : '' }}">
                        <input type="file" id="talent-cv" wire:model="cv" accept="{{ $cvAccept }}"
                            class="absolute inset-0 size-full cursor-pointer opacity-0" aria-labelledby="talent-cv-label"
                            aria-describedby="talent-cv-help{{ $errors->has('cv') ? ' talent-cv-error' : '' }}" @error('cv') aria-invalid="true" @enderror>
                        @php($autofillCv = ! $cv && $temporaryCv && ! $errors->has('cv') ? $temporaryCv : null)
                        <x-line-icon :name="($cv || $autofillCv) && ! $errors->has('cv') ? 'file-text' : 'upload'" class="size-8 text-accent" />
                        @if ($cv && ! $errors->has('cv'))
                            <p class="font-semibold text-fg">{{ $cv->getClientOriginalName() }}</p>
                            <p class="text-sm text-muted">{{ \Illuminate\Support\Number::fileSize($cv->getSize(), 1) }} · {{ __('talent.cv_replace') }}</p>
                        @elseif ($autofillCv)
                            <p class="break-all font-semibold text-fg">{{ $autofillCv->originalName() }}</p>
                            <p class="text-sm text-muted">{{ \Illuminate\Support\Number::fileSize($autofillCv->size(), 1) }} · {{ __('talent.autofill.from_start') }}</p>
                        @else
                            <p class="font-semibold text-fg">{{ __('talent.cv_drop') }}</p>
                        @endif
                        <p id="talent-cv-help" class="text-sm text-muted">{{ __('talent.cv_help', ['size' => $cvMb]) }}</p>
                    </div>
                    <div x-show="uploading" x-cloak class="mt-3 h-1 overflow-hidden rounded-full bg-line" role="progressbar" aria-label="{{ __('talent.cv_uploading') }}" aria-valuemin="0" aria-valuemax="100" x-bind:aria-valuenow="progress">
                        <div class="h-full bg-accent" x-bind:style="'width: ' + progress + '%'"></div>
                    </div>
                    @error('cv')<p id="talent-cv-error" class="{{ $error }}" role="alert">{{ $message }}</p>@enderror
                </div>

                {{-- Two separate consents, never ticked in advance. --}}
                <fieldset class="space-y-4">
                    <legend class="{{ $label }}">{{ __('talent.consent.legend') }}</legend>

                    @if ($roleTitle)
                        <div>
                            <label class="flex cursor-pointer gap-3 rounded-md border border-line bg-surface p-4 has-[:checked]:border-accent">
                                <input type="checkbox" wire:model.live="consentApplication" class="mt-1 size-5 shrink-0 accent-accent"
                                    @error('consentApplication') aria-invalid="true" aria-describedby="talent-consentApplication-error" @enderror>
                                <span class="text-sm leading-relaxed text-fg">
                                    {!! __('talent.consent.application', [
                                        'role' => '<strong>'.e($roleTitle).'</strong>',
                                        'months' => config('talent.consent.application_months'),
                                        'privacy' => '<a href="'.e(route('privacy')).'" class="font-semibold text-accent underline" target="_blank" rel="noopener">'.e(__('ui.legal.privacy')).'</a>',
                                    ]) !!}
                                </span>
                            </label>
                            @error('consentApplication')<p id="talent-consentApplication-error" class="{{ $error }}">{{ $message }}</p>@enderror
                        </div>
                    @endif

                    <div>
                        <label class="flex cursor-pointer gap-3 rounded-md border border-line bg-surface p-4 has-[:checked]:border-accent">
                            <input type="checkbox" wire:model.live="consentTalentPool" class="mt-1 size-5 shrink-0 accent-accent"
                                @error('consentTalentPool') aria-invalid="true" aria-describedby="talent-consentTalentPool-error" @enderror>
                            <span class="text-sm leading-relaxed text-fg">
                                {!! __('talent.consent.talent_pool', [
                                    'months' => config('talent.consent.talent_pool_months'),
                                    'privacy' => '<a href="'.e(route('privacy')).'" class="font-semibold text-accent underline" target="_blank" rel="noopener">'.e(__('ui.legal.privacy')).'</a>',
                                ]) !!}
                                @if ($roleTitle)
                                    <span class="text-muted">({{ __('talent.optional') }})</span>
                                @endif
                            </span>
                        </label>
                        @error('consentTalentPool')<p id="talent-consentTalentPool-error" class="{{ $error }}">{{ $message }}</p>@enderror
                    </div>
                </fieldset>

                {{-- Honeypot: hidden from people, filled in by bots. --}}
                <div class="sr-only" aria-hidden="true">
                    <label for="talent-website">{{ __('contact.honeypot') }}</label>
                    <input type="text" id="talent-website" wire:model="website" tabindex="-1" autocomplete="off">
                </div>

                @if ($turnstile->enabled())
                    <div>
                        <div wire:ignore data-turnstile-widget x-data x-init="window.nobariRenderTurnstile && window.nobariRenderTurnstile($el)"></div>
                        @error('turnstile')<p class="{{ $error }}" role="alert">{{ $message }}</p>@enderror
                    </div>
                @endif
            </div>
        @endif

        {{-- =============== Steps 4 and 5 (optional): education, work experience =============== --}}
        @if ($registered && in_array($step, [4, 5], true))
            @php($kind = $step === 4 ? 'educations' : 'experiences')
            <div class="mt-6 space-y-6" wire:key="talent-step-{{ $step }}">
                <p class="text-muted">{{ __("talent.background.{$kind}.intro") }}</p>
                {{-- Phase 11 addition: the saved CV is scanned for the copy panel; check again until it is ready. --}}
                @if ($savedScanPending)
                    <p class="flex items-center gap-2 text-sm text-muted" role="status" wire:poll.{{ (int) config('talent.scanner.saved.poll_seconds') }}s wire:key="talent-saved-scan-poll">
                        <x-line-icon name="clock" class="size-4 shrink-0 text-accent" />
                        {{ __('talent.background.scan_pending') }}
                    </p>
                @endif
                @include('livewire.partials.background-fields', [
                    'kind' => $kind,
                    'prefix' => 'talent',
                    'field' => $field,
                    'label' => $label,
                    'error' => $error,
                    'optional' => $optional,
                    'card' => 'rounded-lg border border-line bg-surface/60 p-4 sm:p-5',
                ])
            </div>
        @endif

        {{-- Navigation --}}
        @if ($registered)
            <div class="mt-10 flex flex-wrap-reverse items-center justify-between gap-3 border-t border-line pt-6">
                @if ($step === 5)
                    <x-button variant="ghost" wire:click="back" wire:loading.attr="disabled">
                        <x-line-icon name="arrow-left" class="size-4" />
                        {{ __('talent.back') }}
                    </x-button>
                @else
                    <span></span>
                @endif

                <div class="flex flex-wrap items-center gap-3">
                    <x-button variant="ghost" wire:click="skip" wire:loading.attr="disabled">
                        {{ $step === 4 ? __('talent.background.skip') : __('talent.background.skip_finish') }}
                    </x-button>
                    <x-button type="submit" size="lg" wire:loading.attr="disabled" wire:target="saveEducation,finish,skip" class="disabled:opacity-60">
                        <span wire:loading.remove wire:target="saveEducation,finish">{{ $step === 4 ? __('talent.background.save_continue') : __('talent.background.finish') }}</span>
                        <span wire:loading wire:target="saveEducation,finish">{{ __('talent.working') }}</span>
                        @if ($step === 4)
                            <x-line-icon name="arrow-right" class="size-4" />
                        @endif
                    </x-button>
                </div>
            </div>
        @else
        <div class="mt-10 flex flex-wrap-reverse items-center justify-between gap-3 border-t border-line pt-6">
            @if ($step > 1)
                <x-button variant="ghost" wire:click="back" wire:loading.attr="disabled">
                    <x-line-icon name="arrow-left" class="size-4" />
                    {{ __('talent.back') }}
                </x-button>
            @else
                <span></span>
            @endif

            @if ($step < 3)
                <x-button type="submit" size="lg" wire:loading.attr="disabled" wire:target="next,cv" class="disabled:opacity-60">
                    <span wire:loading.remove wire:target="next">{{ __('talent.continue') }}</span>
                    <span wire:loading wire:target="next">{{ __('talent.working') }}</span>
                    <x-line-icon name="arrow-right" class="size-4" />
                </x-button>
            @else
                {{-- Phase 11 addition: both register the person; then steps 4 and 5, or the end. --}}
                <div class="flex flex-wrap items-center gap-3">
                    <x-button variant="ghost" wire:click="submitAndFinish" wire:loading.attr="disabled" wire:target="submit,submitAndFinish,cv" class="disabled:opacity-60">
                        <span wire:loading.remove wire:target="submitAndFinish">{{ __('talent.submit_later') }}</span>
                        <span wire:loading wire:target="submitAndFinish">{{ __('talent.working') }}</span>
                    </x-button>
                    <x-button type="submit" size="lg" wire:loading.attr="disabled" wire:target="submit,submitAndFinish,cv" class="disabled:opacity-60">
                        <span wire:loading.remove wire:target="submit">{{ __('talent.submit_continue') }}</span>
                        <span wire:loading wire:target="submit">{{ __('talent.working') }}</span>
                        <x-line-icon name="arrow-right" class="size-4" />
                    </x-button>
                </div>
            @endif
        </div>
        @if ($step === 3)
            <p class="mt-4 text-sm text-muted sm:text-right">{{ __('talent.submit_choice') }}</p>
        @endif
        @endif
    </form>
</div>

{{-- "Copied" / "Filled in" messages (copy panel, Phase 9); filled by the @script --}}
<div wire:ignore class="contents">
    <div class="pointer-events-none fixed inset-x-0 bottom-20 z-[60] flex justify-center px-4 lg:bottom-6" role="status" aria-live="polite">
        <p data-toast class="hidden rounded-full bg-fg px-4 py-2 text-sm font-semibold text-bg shadow-lg"></p>
    </div>
</div>
</div>

@script
<script>
    /*
     * Keep the answers in localStorage while the form is being filled in, and
     * bring them back after a refresh (then reopen the step). Also: move focus
     * to the step heading when the step changes, and render Turnstile on step 3.
     */
    const key = 'nobari:talent-draft';
    const fields = @js(\App\Livewire\TalentRegistration::DRAFT_FIELDS);
    const maxAge = {{ (int) config('talent.local_draft_days') }} * 864e5;
    const root = $wire.$el;

    const save = () => {
        // Registered (steps 4 and 5): nothing to keep on this device any more.
        if ($wire.$get('registeredId')) {
            try { localStorage.removeItem(key); } catch (error) {}
            return;
        }
        try {
            const values = Object.fromEntries(fields.map((field) => [field, $wire.$get(field)]));
            localStorage.setItem(key, JSON.stringify({ savedAt: Date.now(), step: $wire.$get('step'), values }));
        } catch (error) {}
    };

    try {
        const saved = $wire.$get('registeredId') ? null : JSON.parse(localStorage.getItem(key) || 'null');

        if (saved && Date.now() - saved.savedAt < maxAge && saved.values) {
            for (const field of fields) {
                // A role in the link (Apply now) wins over the saved one.
                if (!(field in saved.values) || (field === 'role' && $wire.$get('role'))) continue;
                $wire.$set(field, saved.values[field], false);
            }
            $wire.resume(Number(saved.step) || 1);
        } else if (saved) {
            localStorage.removeItem(key);
        }
    } catch (error) {}

    let timer;
    root.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(save, 400); });
    root.addEventListener('change', save);

    // Analytics (Phase 10, resources/js/analytics.js): nothing is sent unless it is set up.
    const track = (name, props) => window.nobariTrack?.(name, props);
    let scannerTracked = false;
    const trackScanner = () => {
        if (scannerTracked) return;
        scannerTracked = true;
        track('Autofill used', { method: 'scanner' });
    };
    track('Registration step', { step: $wire.step });

    // Submitted: the answers saved on this device are not needed any more.
    $wire.$on('talent-registered', () => { try { localStorage.removeItem(key); } catch (error) {} });

    // Answers filled in from the CV are kept like typed ones.
    $wire.$on('talent-autofilled', ({ state } = {}) => {
        save();
        if (state === 'done' || state === 'partial') track('Autofill used', { method: 'ai' });
    });

    /*
     * Copy panel (Phase 9). Clicks are handled here for the whole form, so
     * they keep working when Livewire re-renders the panel:
     * - [data-copy]: copies its text (Clipboard API, or a hidden textarea
     *   where that is not allowed, such as plain http).
     * - [data-block]: fills in the form field selected last, or copies the
     *   block when no field is selected. Selecting text to copy by hand
     *   still works: a click that ends a selection does nothing.
     * - A one-line field gets one line of a block of several lines (an
     *   address, a list): the clicked [data-line] in the text view, or in the
     *   page view the line at the height of the click within the box.
     */
    const messages = { copied: @js(__('talent.scanner.copied')), filled: @js(__('talent.scanner.filled', ['field' => ':field'])) };
    let target = null;
    let toastTimer;

    const toast = (message) => {
        const box = root.querySelector('[data-toast]');
        if (!box) return;
        box.textContent = message;
        box.classList.remove('hidden');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => box.classList.add('hidden'), 2200);
    };

    const copyText = async (text) => {
        try {
            await navigator.clipboard.writeText(text);
        } catch (error) {
            const area = document.createElement('textarea');
            area.value = text;
            area.setAttribute('readonly', '');
            area.style.position = 'fixed';
            area.style.top = '-1000px';
            document.body.appendChild(area);
            area.select();
            try { document.execCommand('copy'); } finally { area.remove(); }
        }
        toast(messages.copied);
    };

    const fillable = (el) => el instanceof HTMLElement && el.closest('#talent-form') && el.id !== 'talent-website'
        && ((el.tagName === 'INPUT' && ['text', 'email', 'tel', 'url'].includes(el.type)) || el.tagName === 'TEXTAREA');

    const labelOf = (el) => {
        const label = el.id ? root.querySelector(`label[for="${el.id}"]`) : null;
        return (label?.textContent || el.getAttribute('aria-label') || '').replace(/\(.*?\)/g, '').trim();
    };

    const showTarget = () => {
        const hint = root.querySelector('[data-fill-target]');
        if (!hint) return;
        hint.textContent = target ? hint.dataset.template.replace(':field', labelOf(target)) : '';
        hint.classList.toggle('hidden', !target);
    };

    const lineAt = (block, event) => {
        const lines = block.dataset.text.split('\n');
        if (lines.filter((line) => line.trim()).length < 2) return block.dataset.text;
        const marked = event.target.closest('[data-line]');
        let index;
        if (marked && block.contains(marked)) {
            index = Number(marked.dataset.line);
        } else {
            const box = block.getBoundingClientRect();
            index = Math.floor(((event.clientY - box.top) / Math.max(box.height, 1)) * lines.length);
        }
        const line = lines[Math.min(lines.length - 1, Math.max(0, index))].trim();
        return line || block.dataset.text;
    };

    const fill = (el, text) => {
        if (el.id === 'talent-skill-input') {
            text.split(/[\n,;•·|]+/).map((skill) => skill.trim()).filter(Boolean).forEach((skill) => $wire.addSkill(skill));
        } else {
            const model = [...el.attributes].find((attribute) => attribute.name.startsWith('wire:model'))?.value;
            if (!model) return;
            let value = el.tagName === 'TEXTAREA'
                ? (el.value.trim() ? el.value.trimEnd() + '\n\n' + text : text)
                : text.replace(/\s*\n\s*/g, ' ').trim();
            const max = Number(el.getAttribute('maxlength')) || 0;
            if (max) value = value.slice(0, max);
            el.value = value;
            el.dispatchEvent(new Event('input', { bubbles: true }));
            $wire.$set(model, value);
        }
        toast(messages.filled.replace(':field', labelOf(el)));
        window.dispatchEvent(new CustomEvent('talent-close-cv'));
        el.focus();
    };

    root.addEventListener('focusin', (event) => {
        if (event.target.closest('[data-copy-panel], [data-keep-target]')) return;
        target = fillable(event.target) ? event.target : null;
        showTarget();
    });

    root.addEventListener('click', (event) => {
        const button = event.target.closest('[data-copy]');
        if (button) {
            event.preventDefault();
            copyText(button.dataset.copy);
            trackScanner();
            return;
        }
        const block = event.target.closest('[data-block]');
        if (!block || window.getSelection()?.toString()) return;
        trackScanner();
        if (target?.isConnected) {
            const whole = target.tagName === 'TEXTAREA' || target.id === 'talent-skill-input';
            fill(target, whole ? block.dataset.text : lineAt(block, event));
        }
        else copyText(block.dataset.text);
    });

    $wire.$on('talent-filled', ({ message }) => { toast(message); save(); trackScanner(); });

    // After a failed Next or Submit: focus the first field with an error (its
    // label, "invalid" and the message are read out), or false if there is none.
    const focusFirstError = () => {
        const field = root.querySelector('#talent-form [aria-invalid="true"]');
        if (!field) return false;
        const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
        field.scrollIntoView({ behavior: reduce ? 'auto' : 'smooth', block: 'center' });
        field.focus({ preventScroll: true });
        return true;
    };
    $wire.$on('talent-invalid', () => requestAnimationFrame(focusFirstError));

    $wire.$on('talent-step', ({ step }) => {
        save();
        track('Registration step', { step });
        target = null;
        showTarget();
        requestAnimationFrame(() => {
            if (focusFirstError()) return;
            const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
            root.scrollIntoView({ behavior: reduce ? 'auto' : 'smooth', block: 'start' });
            root.querySelector('[data-step-heading]')?.focus({ preventScroll: true });
        });
    });

    // Cloudflare Turnstile, loaded only when step 3 needs it.
    const sitekey = @js($turnstile->enabled() ? $turnstile->siteKey() : null);

    if (sitekey) {
        let waiting = [];
        const render = (el) => {
            if (el.dataset.widgetId) return;
            el.dataset.widgetId = window.turnstile.render(el, {
                sitekey,
                theme: 'auto',
                size: 'flexible',
                language: @js($locale),
                callback: (token) => $wire.$set('turnstileToken', token, false),
                'expired-callback': () => $wire.$set('turnstileToken', '', false),
                'error-callback': () => $wire.$set('turnstileToken', '', false),
            });
        };

        window.nobariTurnstileLoaded = () => { waiting.forEach(render); waiting = []; };
        window.nobariRenderTurnstile = (el) => {
            if (window.turnstile) return render(el);
            waiting.push(el);
            if (!document.querySelector('script[data-turnstile]')) {
                const script = document.createElement('script');
                script.src = @js(\App\Services\Turnstile::SCRIPT_URL) + '?render=explicit&onload=nobariTurnstileLoaded';
                script.async = true;
                script.dataset.turnstile = '';
                document.head.appendChild(script);
            }
        };

        root.querySelectorAll('[data-turnstile-widget]').forEach((el) => window.nobariRenderTurnstile(el));

        $wire.$on('talent-turnstile-reset', () => {
            const el = root.querySelector('[data-turnstile-widget]');
            if (el?.dataset.widgetId && window.turnstile) window.turnstile.reset(el.dataset.widgetId);
        });
    }
</script>
@endscript
