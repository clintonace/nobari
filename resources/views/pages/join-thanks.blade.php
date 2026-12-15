{{--
    After the Talent Network form. The same message for everyone, so the page
    never reveals whether an email address was already registered (the email
    itself says so). noindex; clears the answers saved on this device.
--}}
@php
    $locale = app()->getLocale();
@endphp

<x-layouts.public page="join_thanks" :noindex="true">
    <section class="mx-auto max-w-3xl px-4 pt-16 pb-24 sm:px-6 sm:pt-24 lg:px-8" aria-labelledby="page-title">
        <x-section-label number="06">{{ __('ui.nav.join') }}</x-section-label>
        <h1 id="page-title" class="mt-5 text-title font-bold text-fg">{{ __('pages.join_thanks.heading') }}</h1>

        <x-glass-card class="mt-8">
            <div class="flex gap-4">
                <x-line-icon name="mail" class="mt-0.5 size-6 text-accent" />
                <div class="space-y-4 leading-relaxed text-fg">
                    <p>{{ __('talent.thanks.sent', ['days' => config('talent.verification_days')]) }}</p>
                    {{-- Phase 11 addition: "Resend the email" for the visitor who just submitted. --}}
                    <livewire:resend-verification />
                    {{-- Phase 11 addition: the optional steps can be done later. --}}
                    <p class="text-muted">{{ __('talent.thanks.later') }}</p>
                </div>
            </div>
        </x-glass-card>

        <div class="mt-8 flex flex-wrap gap-3">
            <x-button :href="url($locale.'/'.trans('routes.careers', [], $locale))">{{ __('talent.thanks.roles') }}</x-button>
            <x-button :href="url($locale)" variant="ghost">{{ __('talent.thanks.home') }}</x-button>
        </div>
    </section>

    {{-- Analytics (Phase 10): only right after a real submission, not on a reload. --}}
    @if (session('talent.submitted'))
        <div hidden data-analytics-event="Registration submitted" data-analytics-props="{{ json_encode(['method' => session('talent.submitted')]) }}"></div>
    @endif

    {{-- The form is done: forget the answers saved on this device. --}}
    <script nonce="{{ Vite::cspNonce() }}">try { localStorage.removeItem('nobari:talent-draft'); } catch (e) {}</script>
</x-layouts.public>
