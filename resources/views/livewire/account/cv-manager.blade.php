{{--
    "My CV" (Phase 11, App\Livewire\Account\CvManager): the current CV, a new
    one to replace it, and the earlier versions (kept for the recruitment team).
--}}
@use('App\Support\Account\AccountUrls')
@use('Illuminate\Support\Number')

@php
    $locale = app()->getLocale();
    $date = fn ($value) => $value?->clone()->timezone(config('careers.timezone'))->locale($locale)->isoFormat('LLL');
    $mb = (int) (config('talent.cv.max_kb') / 1024);
    $link = 'inline-flex min-h-11 items-center gap-2 text-sm font-semibold text-accent hover:underline';
@endphp

<div class="grid gap-6 lg:grid-cols-2">
    <section class="dash-glass p-6" aria-labelledby="cv-current">
        <h2 id="cv-current" class="text-base font-semibold text-fg">{{ __('account.cv.current') }}</h2>

        @if ($candidate->cv_path)
            <div class="mt-4 flex items-start gap-4 rounded-xl border border-line p-4">
                <x-line-icon name="file-text" class="mt-0.5 size-6 shrink-0 text-accent" />
                <div class="min-w-0">
                    <p class="truncate font-semibold text-fg">{{ $candidate->cv_original_name }}</p>
                    <p class="text-sm text-muted">
                        {{ __('account.cv.uploaded', ['date' => $date($candidate->cv_uploaded_at)]) }}
                        @if ($candidate->cv_size) · {{ Number::fileSize($candidate->cv_size) }} @endif
                    </p>
                    <a href="{{ AccountUrls::to('account_cv_download', ['version' => 'current']) }}" class="{{ $link }}">{{ __('account.cv.download') }}</a>
                </div>
            </div>
        @else
            <p class="mt-4 text-muted">{{ __('account.cv.none') }}</p>
        @endif

        <form wire:submit="save" class="mt-6 border-t border-line pt-6" novalidate>
            <label for="cv-file" class="text-sm font-semibold text-fg">{{ $candidate->cv_path ? __('account.cv.replace') : __('account.cv.upload') }}</label>
            <p id="cv-file-help" class="mt-1 text-sm text-muted">{{ __('account.cv.help', ['size' => $mb]) }}</p>
            <input type="file" id="cv-file" wire:model="cv" accept=".pdf,application/pdf"
                aria-describedby="cv-file-help{{ $errors->has('cv') ? ' cv-file-error' : '' }}" @error('cv') aria-invalid="true" @enderror
                class="mt-3 block w-full rounded-md border border-dashed border-line bg-surface/60 p-3 text-sm text-fg file:mr-4 file:rounded-md file:border-0 file:bg-accent file:px-4 file:py-2 file:font-semibold file:text-accent-contrast">
            <p wire:loading wire:target="cv" class="mt-2 text-sm text-muted" role="status">{{ __('account.cv.uploading') }}</p>
            @error('cv')<p id="cv-file-error" class="mt-2 text-sm text-red-600 dark:text-red-400" role="alert">{{ $message }}</p>@enderror

            <div class="mt-4 flex flex-wrap items-center gap-4">
                {{-- Disabled only while uploading or saving: a server-side disabled here would be put back by wire:loading after the upload. --}}
                <x-button type="submit" wire:loading.attr="disabled" wire:target="cv,save">{{ __('account.cv.save') }}</x-button>
                <p class="text-sm text-fg" role="status" aria-live="polite">
                    @if ($replaced)
                        <span class="inline-flex items-center gap-2"><x-line-icon name="check" class="size-5 text-accent" /> {{ __('account.cv.saved') }}</span>
                    @endif
                </p>
            </div>
        </form>
    </section>

    <section class="dash-glass p-6" aria-labelledby="cv-history">
        <h2 id="cv-history" class="text-base font-semibold text-fg">{{ __('account.cv.history') }}</h2>
        <p class="mt-1 text-sm text-muted">{{ __('account.cv.history_intro') }}</p>

        @if ($versions->isEmpty())
            <p class="mt-4 text-muted">{{ __('account.cv.history_empty') }}</p>
        @else
            <ul class="mt-4 divide-y divide-line" role="list">
                @foreach ($versions as $version)
                    <li class="flex flex-wrap items-center justify-between gap-3 py-3" wire:key="cv-version-{{ $version->id }}">
                        <div class="min-w-0">
                            <p class="truncate font-semibold text-fg">{{ $version->original_name ?? __('account.cv.unnamed') }}</p>
                            <p class="text-sm text-muted">{{ __('account.cv.replaced_on', ['date' => $date($version->replaced_at)]) }}</p>
                        </div>
                        <a href="{{ AccountUrls::to('account_cv_download', ['version' => $version->id]) }}" class="{{ $link }}">
                            {{ __('account.cv.download') }}
                            <span class="sr-only">: {{ $version->original_name }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</div>
