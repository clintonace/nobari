{{--
    Job alerts (Phase 11, App\Http\Controllers\Account\JobAlertsController):
    opt in or out of emails about new roles that match the main field or skills.
--}}
@use('App\Support\Account\AccountUrls')

@php
    $locale = app()->getLocale();
    $since = $candidate->job_alerts_at?->clone()->timezone(config('careers.timezone'))->locale($locale)->isoFormat('LL');
@endphp

<x-layouts.account page="alerts" :title="__('account.alerts.title')" :intro="__('account.alerts.intro')">
    <section class="dash-glass max-w-3xl p-6" aria-labelledby="alerts-state">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 id="alerts-state" class="text-base font-semibold text-fg">
                    {{ $candidate->job_alerts ? __('account.alerts.state_on') : __('account.alerts.state_off') }}
                </h2>
                @if ($candidate->job_alerts && $since)
                    <p class="mt-1 text-sm text-muted">{{ __('account.alerts.since', ['date' => $since]) }}</p>
                @endif
            </div>

            <form method="POST" action="{{ AccountUrls::to('account_alerts') }}">
                @csrf
                @method('PUT')
                <input type="hidden" name="job_alerts" value="{{ $candidate->job_alerts ? '0' : '1' }}">
                <x-button type="submit" :variant="$candidate->job_alerts ? 'ghost' : 'primary'">
                    {{ $candidate->job_alerts ? __('account.alerts.turn_off') : __('account.alerts.turn_on') }}
                </x-button>
            </form>
        </div>

        <div class="mt-6 border-t border-line pt-6 text-sm text-muted">
            <p>{{ __('account.alerts.how', ['field' => $candidate->discipline?->label() ?? '–']) }}</p>
            <p class="mt-2">
                {{ __('account.alerts.improve') }}
                <a href="{{ AccountUrls::to('account_profile') }}" class="font-semibold text-fg underline decoration-accent underline-offset-4 hover:text-accent">{{ __('account.nav.profile') }}</a>
            </p>
        </div>
    </section>
</x-layouts.account>
