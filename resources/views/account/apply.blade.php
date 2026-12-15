{{--
    Quick apply (Phase 11, App\Http\Controllers\Account\QuickApplyController):
    the role, what will be sent (the saved profile and CV) and the consent.
    state: ready · applied (already) · closed · no_cv.
--}}
@use('App\Support\Account\AccountUrls')

@php
    $locale = app()->getLocale();
    $title = $role->translated('title', $locale);
    $privacyUrl = url($locale.'/'.trans('routes.privacy', [], $locale));
@endphp

<x-layouts.account page="applications" :title="__('account.apply.title', ['title' => $title])" :intro="$role->location($locale)">
    <div class="grid gap-6 lg:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
        <section class="dash-glass p-6" aria-labelledby="send-title">
            @if ($state === 'ready')
                <h2 id="send-title" class="text-base font-semibold text-fg">{{ __('account.apply.what_we_send') }}</h2>
                <dl class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div>
                        <dt class="text-sm text-muted">{{ __('talent.fields.name') }}</dt>
                        <dd class="font-semibold text-fg">{{ $candidate->name }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm text-muted">{{ __('talent.fields.jobTitle') }}</dt>
                        <dd class="font-semibold text-fg">{{ $candidate->job_title }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm text-muted">{{ __('talent.fields.discipline') }}</dt>
                        <dd class="font-semibold text-fg">{{ $candidate->discipline?->label() }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm text-muted">{{ __('talent.fields.cv') }}</dt>
                        <dd class="font-semibold text-fg">{{ $candidate->cv_original_name }}</dd>
                    </div>
                </dl>
                <p class="mt-4 text-sm text-muted">
                    {{ __('account.apply.check_profile') }}
                    <a href="{{ AccountUrls::to('account_profile') }}" class="font-semibold text-fg underline decoration-accent underline-offset-4 hover:text-accent">{{ __('account.nav.profile') }}</a> ·
                    <a href="{{ AccountUrls::to('account_cv') }}" class="font-semibold text-fg underline decoration-accent underline-offset-4 hover:text-accent">{{ __('account.nav.cv') }}</a>
                </p>

                <form method="POST" action="{{ AccountUrls::to('account_apply', ['slug' => $role->slug]) }}" class="mt-6 border-t border-line pt-6" novalidate>
                    @csrf
                    <label class="flex items-start gap-3 text-sm text-fg">
                        <input type="checkbox" name="consent" value="1" class="mt-0.5 dash-checkbox shrink-0" required
                            @error('consent') aria-invalid="true" aria-describedby="apply-consent-error" @enderror>
                        <span>
                            {{ __('account.apply.consent', ['title' => $title]) }}
                            <a href="{{ $privacyUrl }}" class="font-semibold underline decoration-accent underline-offset-4 hover:text-accent">{{ __('talent.renew.privacy') }}</a>
                        </span>
                    </label>
                    @error('consent')<p id="apply-consent-error" class="mt-2 text-sm text-red-600 dark:text-red-400" role="alert">{{ $message }}</p>@enderror

                    <x-button type="submit" class="mt-6">{{ __('account.apply.button') }}</x-button>
                </form>
            @else
                <h2 id="send-title" class="text-base font-semibold text-fg">{{ __("account.apply.state.{$state}.heading") }}</h2>
                <p class="mt-2 text-fg">{{ __("account.apply.state.{$state}.text") }}</p>
                <div class="mt-6 flex flex-wrap gap-3">
                    @if ($state === 'applied')
                        <x-button :href="AccountUrls::to('account_applications')">{{ __('account.nav.applications') }}</x-button>
                    @elseif ($state === 'no_cv')
                        <x-button :href="AccountUrls::to('account_cv')">{{ __('account.nav.cv') }}</x-button>
                    @else
                        <x-button :href="url($locale.'/'.trans('routes.careers', [], $locale))">{{ __('talent.thanks.roles') }}</x-button>
                    @endif
                </div>
            @endif
        </section>

        <aside class="dash-glass p-6" aria-labelledby="role-title">
            <h2 id="role-title" class="text-base font-semibold text-fg">{{ __('account.apply.about_role') }}</h2>
            <p class="mt-2 text-muted">{{ $role->translated('summary', $locale) }}</p>
            <a href="{{ $role->publicUrl($locale) }}" class="mt-4 inline-flex min-h-11 items-center gap-2 text-sm font-semibold text-accent hover:underline">
                {{ __('account.apply.see_role') }}
                <x-line-icon name="arrow-right" class="size-4" />
            </a>
        </aside>
    </div>
</x-layouts.account>
