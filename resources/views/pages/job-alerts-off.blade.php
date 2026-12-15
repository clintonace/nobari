{{--
    "Stop job alerts" (Phase 11, App\Http\Controllers\JobAlertUnsubscribeController),
    from the link in a job alert email. ready: the button (a POST, so opening
    the link alone changes nothing) · stopped: done · already: alerts were off ·
    invalid (also when opened directly): altered link. noindex.
--}}
@php
    $locale = app()->getLocale();
@endphp

<x-layouts.public page="job_alerts_off" :title="__('account.alerts_off.title')" :description="__('account.alerts_off.ready')" :noindex="true">
    <section class="mx-auto max-w-3xl px-4 pt-16 pb-24 sm:px-6 sm:pt-24 lg:px-8" aria-labelledby="page-title">
        <x-section-label number="06">{{ __('ui.nav.join') }}</x-section-label>
        <h1 id="page-title" class="mt-5 text-title font-bold text-fg">{{ __('account.alerts_off.title') }}</h1>

        <x-glass-card class="mt-8">
            <div class="flex gap-4" @if ($status !== 'ready') role="status" @endif>
                <x-line-icon :name="match ($status) { 'stopped', 'already' => 'check', 'ready' => 'mail', default => 'clock' }" class="mt-0.5 size-6 text-accent" />
                <p class="leading-relaxed text-fg">{{ __("account.alerts_off.{$status}") }}</p>
            </div>
        </x-glass-card>

        <div class="mt-8 flex flex-wrap gap-3">
            @if ($status === 'ready')
                <form method="POST" action="{{ url($locale.'/'.trans('routes.job_alerts_off', [], $locale)) }}">
                    @csrf
                    <x-button type="submit">{{ __('account.alerts_off.button') }}</x-button>
                </form>
            @endif
            <x-button :href="url($locale.'/'.trans('routes.careers', [], $locale))" :variant="$status === 'ready' ? 'ghost' : 'primary'">{{ __('talent.thanks.roles') }}</x-button>
        </div>
    </section>
</x-layouts.public>
