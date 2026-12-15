{{--
    Login step 2 (Phase 11): the code from the authenticator app, or one
    recovery code. Posts to Fortify's TwoFactorAuthenticatedSessionController.
    noindex.
--}}
@php
    $field = 'dash-input mt-2';
    $recovery = $errors->has('recovery_code') || old('recovery_code');
@endphp

<x-layouts.account-simple :title="__('account.two_factor.title')">
    <form method="POST" action="{{ route('two-factor.login.store') }}" class="space-y-6" novalidate>
        @csrf
        <p class="text-center text-sm text-muted">{{ __('account.two_factor.intro') }}</p>

        <div>
            <label for="two-factor-code" class="dash-label">{{ __('account.two_factor.code') }}</label>
            <input type="text" id="two-factor-code" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="10" @unless ($recovery) autofocus @endunless
                class="{{ $field }} font-mono tracking-[0.3em]" @error('code') aria-invalid="true" aria-describedby="two-factor-code-error" @enderror>
            @error('code')<p id="two-factor-code-error" class="dash-error" role="alert">{{ $message }}</p>@enderror
        </div>

        <div class="border-t border-line pt-6">
            <label for="two-factor-recovery" class="dash-label">{{ __('account.two_factor.recovery_code') }}</label>
            <p class="mt-1 text-sm text-muted">{{ __('account.two_factor.recovery_help') }}</p>
            <input type="text" id="two-factor-recovery" name="recovery_code" autocomplete="off" maxlength="40" @if ($recovery) autofocus @endif
                class="{{ $field }} font-mono" @error('recovery_code') aria-invalid="true" aria-describedby="two-factor-recovery-error" @enderror>
            @error('recovery_code')<p id="two-factor-recovery-error" class="dash-error" role="alert">{{ $message }}</p>@enderror
        </div>

        <x-button type="submit" class="w-full">{{ __('account.two_factor.button') }}</x-button>
    </form>

    <p class="mt-6 text-center text-sm">
        <a href="{{ route('login') }}" class="font-semibold text-accent hover:underline">{{ __('account.two_factor.back') }}</a>
    </p>
</x-layouts.account-simple>
