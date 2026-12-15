{{--
    "Security" (Phase 11, App\Livewire\Account\SecuritySettings): change the
    password; optional two-factor login with an authenticator app.
    twoFactorState: off · setup (QR code shown, waiting for a code) · on.
--}}
@php
    $field = 'dash-input mt-2';
    $label = 'text-sm font-semibold text-fg';
    $error = 'mt-2 text-sm text-red-600 dark:text-red-400';
    $invalid = fn (string $name) => $errors->has($name) ? 'aria-invalid="true" aria-describedby="security-'.$name.'-error"' : '';
@endphp

<div class="grid gap-6 lg:grid-cols-2">
    {{-- Password --}}
    <section class="dash-glass p-6" aria-labelledby="security-password">
        <h2 id="security-password" class="text-base font-semibold text-fg">{{ __('account.security.password_title') }}</h2>

        <form wire:submit="changePassword" class="mt-4 space-y-5" novalidate>
            <div>
                <label for="security-currentPassword" class="{{ $label }}">{{ __('account.fields.current_password') }}</label>
                <input type="password" id="security-currentPassword" wire:model="currentPassword" autocomplete="current-password" required class="{{ $field }}" {!! $invalid('currentPassword') !!}>
                @error('currentPassword')<p id="security-currentPassword-error" class="{{ $error }}">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="security-password-new" class="{{ $label }}">{{ __('account.fields.new_password') }}</label>
                <p id="security-password-help" class="mt-1 text-sm text-muted">{{ __('account.password_help') }}</p>
                <input type="password" id="security-password-new" wire:model="password" autocomplete="new-password" required class="{{ $field }}"
                    aria-describedby="security-password-help{{ $errors->has('password') ? ' security-password-error' : '' }}" @error('password') aria-invalid="true" @enderror>
                @error('password')<p id="security-password-error" class="{{ $error }}">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="security-password-confirmation" class="{{ $label }}">{{ __('account.fields.password_confirmation') }}</label>
                <input type="password" id="security-password-confirmation" wire:model="password_confirmation" autocomplete="new-password" required class="{{ $field }}">
            </div>
            <div class="flex flex-wrap items-center gap-4">
                <x-button type="submit">{{ __('account.security.password_button') }}</x-button>
                <p class="text-sm text-fg" role="status" aria-live="polite">
                    @if ($passwordChanged)
                        <span class="inline-flex items-center gap-2"><x-line-icon name="check" class="size-5 text-accent" /> {{ __('account.security.password_changed') }}</span>
                    @endif
                </p>
            </div>
        </form>
    </section>

    {{-- Two-factor login --}}
    <section class="dash-glass p-6" aria-labelledby="security-2fa">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 id="security-2fa" class="text-base font-semibold text-fg">{{ __('account.security.two_factor_title') }}</h2>
            <span @class([
                'rounded-full px-3 py-1 text-xs font-semibold',
                'bg-accent/15 text-fg ring-1 ring-accent/40' => $twoFactorState === 'on',
                'bg-fg/5 text-muted ring-1 ring-line' => $twoFactorState !== 'on',
            ])>{{ __("account.security.two_factor_state.{$twoFactorState}") }}</span>
        </div>
        <p class="mt-2 text-muted">{{ __('account.security.two_factor_intro') }}</p>

        @if ($twoFactorState === 'setup')
            <div class="mt-6 space-y-4 border-t border-line pt-6">
                <p class="text-fg">{{ __('account.security.scan') }}</p>
                <div class="inline-block rounded-xl bg-white p-3" role="img" aria-label="{{ __('account.security.qr_label') }}">{!! $qrCode !!}</div>
                <p class="text-sm text-muted">
                    {{ __('account.security.secret') }}
                    <code class="font-mono text-fg break-all">{{ $secret }}</code>
                </p>

                <form wire:submit="confirmTwoFactor" class="space-y-4" novalidate>
                    <div>
                        <label for="security-code" class="{{ $label }}">{{ __('account.two_factor.code') }}</label>
                        <input type="text" id="security-code" wire:model="code" inputmode="numeric" autocomplete="one-time-code" maxlength="10" required class="{{ $field }} max-w-48 font-mono tracking-[0.3em]" {!! $invalid('code') !!}>
                        @error('code')<p id="security-code-error" class="{{ $error }}">{{ $message }}</p>@enderror
                    </div>
                    <div class="flex flex-wrap gap-3">
                        <x-button type="submit">{{ __('account.security.confirm') }}</x-button>
                        <x-button type="button" variant="ghost" wire:click="cancelTwoFactor">{{ __('account.security.cancel') }}</x-button>
                    </div>
                </form>
            </div>
        @else
            @if ($recoveryCodes !== [])
                <div class="mt-6 rounded-xl border border-accent/40 bg-accent/10 p-4">
                    <p class="font-semibold text-fg">{{ __('account.security.recovery_title') }}</p>
                    <p class="mt-1 text-sm text-muted">{{ __('account.security.recovery_text') }}</p>
                    <ul class="mt-3 grid grid-cols-2 gap-2 font-mono text-sm text-fg" role="list">
                        @foreach ($recoveryCodes as $recoveryCode)
                            <li>{{ $recoveryCode }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form class="mt-6 space-y-4 border-t border-line pt-6" novalidate
                @if ($twoFactorState === 'on') wire:submit="disableTwoFactor" @else wire:submit="enableTwoFactor" @endif>
                <div>
                    <label for="security-twoFactorPassword" class="{{ $label }}">{{ __('account.fields.password') }}</label>
                    <input type="password" id="security-twoFactorPassword" wire:model="twoFactorPassword" autocomplete="current-password" required class="{{ $field }}" {!! $invalid('twoFactorPassword') !!}>
                    @error('twoFactorPassword')<p id="security-twoFactorPassword-error" class="{{ $error }}">{{ $message }}</p>@enderror
                </div>
                <div class="flex flex-wrap gap-3">
                    @if ($twoFactorState === 'on')
                        <x-button type="submit" variant="ghost">{{ __('account.security.turn_off') }}</x-button>
                        <x-button type="button" variant="ghost" wire:click="regenerateRecoveryCodes">{{ __('account.security.new_codes') }}</x-button>
                    @else
                        <x-button type="submit">{{ __('account.security.turn_on') }}</x-button>
                    @endif
                </div>
            </form>
        @endif
    </section>
</div>
