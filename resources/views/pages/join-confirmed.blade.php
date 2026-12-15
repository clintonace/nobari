{{--
    Where the "confirm your email" link lands (via App\Http\Controllers\TalentVerificationController).
    activated: profile now active · updated: held changes applied · already: nothing to do ·
    invalid (also when opened directly): expired or altered link. noindex.
    Phase 11: account_claim_url (session, set by the controller) when the candidate
    has no dashboard password yet: the "Set your password" card.
--}}
@php
    $locale = app()->getLocale();
    $status = session('talent_confirmation');
    $status = in_array($status, ['activated', 'updated', 'already'], true) ? $status : 'invalid';
    $joinUrl = url($locale.'/'.trans('routes.join', [], $locale));
    $claimUrl = $status !== 'invalid' ? session('account_claim_url') : null;
@endphp

<x-layouts.public page="join_confirmed" :noindex="true">
    <section class="mx-auto max-w-3xl px-4 pt-16 pb-24 sm:px-6 sm:pt-24 lg:px-8" aria-labelledby="page-title">
        <x-section-label number="06">{{ __('ui.nav.join') }}</x-section-label>
        <h1 id="page-title" class="mt-5 text-title font-bold text-fg">{{ __("talent.confirmed.{$status}.heading") }}</h1>

        <x-glass-card class="mt-8">
            <div class="flex gap-4" role="status">
                <x-line-icon :name="$status === 'invalid' ? 'clock' : 'check'" class="mt-0.5 size-6 text-accent" />
                <p class="leading-relaxed text-fg">{{ __("talent.confirmed.{$status}.text", ['days' => config('talent.verification_days')]) }}</p>
            </div>
        </x-glass-card>

        @if ($claimUrl)
            <x-glass-card class="mt-6" aria-labelledby="claim-title">
                <div class="flex gap-4">
                    <x-line-icon name="shield" class="mt-0.5 size-6 text-accent" />
                    <div>
                        <h2 id="claim-title" class="text-lg font-semibold text-fg">{{ __('account.claim.heading') }}</h2>
                        <p class="mt-2 leading-relaxed text-muted">{{ __('account.claim.text', ['minutes' => config('auth.passwords.candidates.expire')]) }}</p>
                        <x-button :href="$claimUrl" class="mt-5">{{ __('account.claim.button') }}</x-button>
                    </div>
                </div>
            </x-glass-card>
        @endif

        <div class="mt-8 flex flex-wrap gap-3">
            @if ($status === 'invalid')
                <x-button :href="$joinUrl">{{ __('talent.confirmed.form') }}</x-button>
            @else
                <x-button :href="url($locale.'/'.trans('routes.careers', [], $locale))">{{ __('talent.thanks.roles') }}</x-button>
            @endif
            <x-button :href="url($locale)" variant="ghost">{{ __('talent.thanks.home') }}</x-button>
        </div>
    </section>
</x-layouts.public>
