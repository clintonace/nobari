{{--
    "Keep my profile" (App\Http\Controllers\ConsentRenewalController), from the
    consent reminder email. ready: shows the end date and the button (a POST,
    so opening the link alone never renews) · renewed: the new end date ·
    invalid (also when opened directly): expired, altered or already used link. noindex.
--}}
@php
    $locale = app()->getLocale();
    $date = $expiresAt?->clone()->timezone(config('careers.timezone'))->locale($locale)->isoFormat('LL');
    $months = config('talent.consent.talent_pool_months');
    $privacyUrl = url($locale.'/'.trans('routes.privacy', [], $locale));
@endphp

<x-layouts.public page="consent_renew" :noindex="true">
    <section class="mx-auto max-w-3xl px-4 pt-16 pb-24 sm:px-6 sm:pt-24 lg:px-8" aria-labelledby="page-title">
        <x-section-label number="06">{{ __('ui.nav.join') }}</x-section-label>
        <h1 id="page-title" class="mt-5 text-title font-bold text-fg">{{ __("talent.renew.{$status}.heading") }}</h1>

        <x-glass-card class="mt-8">
            <div class="flex gap-4" @if ($status !== 'ready') role="status" @endif>
                <x-line-icon :name="match ($status) { 'renewed' => 'check', 'ready' => 'shield', default => 'clock' }" class="mt-0.5 size-6 text-accent" />
                <div class="space-y-4 leading-relaxed text-fg">
                    <p>{{ __("talent.renew.{$status}.text", ['date' => $date, 'months' => $months]) }}</p>

                    @if ($status === 'ready')
                        <p class="text-muted">
                            {{ __('talent.renew.ready.consent', ['months' => $months]) }}
                            <a href="{{ $privacyUrl }}" class="font-semibold text-fg underline decoration-accent underline-offset-4 hover:text-accent">{{ __('talent.renew.privacy') }}</a>
                        </p>
                    @endif
                </div>
            </div>
        </x-glass-card>

        <div class="mt-8 flex flex-wrap gap-3">
            @if ($status === 'ready')
                <form method="POST" action="{{ url($locale.'/'.trans('routes.consent_renew', [], $locale)) }}">
                    @csrf
                    <x-button type="submit">{{ __('talent.renew.button', ['months' => $months]) }}</x-button>
                </form>
                <x-button :href="url($locale)" variant="ghost">{{ __('talent.renew.not_now') }}</x-button>
            @else
                <x-button :href="url($locale.'/'.trans('routes.careers', [], $locale))">{{ __('talent.thanks.roles') }}</x-button>
                <x-button :href="url($locale)" variant="ghost">{{ __('talent.thanks.home') }}</x-button>
            @endif
        </div>
    </section>
</x-layouts.public>
