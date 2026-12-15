{{--
    Candidate login (Phase 11), Laravel Fortify on the "candidate" guard.
    Posts to Fortify's AuthenticatedSessionController (route login.store).
    With two-factor login on, Fortify continues at the code page. noindex.

    Phase 11 redesign: icons in the fields, a show/hide button in the password
    field (initPasswordToggle in app.js; hidden without JavaScript), an arrow
    on the button, and the two other ways in (join, set a first password) as
    rows under the form (.auth-* in resources/css/pages.css).
--}}
@php
    $field = 'dash-input auth-input';
@endphp

<x-layouts.account-simple :title="__('account.login.title')" :intro="__('account.login.intro')">
    @if (session('status'))
        <p class="mb-6 flex gap-3 rounded-lg border border-accent/40 bg-accent/10 p-4 text-sm text-fg" role="status">
            <x-line-icon name="check" class="size-5 shrink-0 text-accent" />
            {{ session('status') }}
        </p>
    @endif

    <form method="POST" action="{{ route('login.store') }}" class="space-y-6" novalidate>
        @csrf

        <div>
            <label for="login-email" class="dash-label">{{ __('account.fields.email') }}</label>
            <div class="auth-field mt-2">
                <x-line-icon name="mail" class="auth-field-icon size-[1.125rem]" />
                <input type="email" id="login-email" name="email" value="{{ old('email') }}" autocomplete="username" required autofocus
                    class="{{ $field }}" @error('email') aria-invalid="true" aria-describedby="login-email-error" @enderror>
            </div>
            @error('email')<p id="login-email-error" class="dash-error" role="alert">{{ $message }}</p>@enderror
        </div>

        <div>
            <div class="flex items-baseline justify-between gap-4">
                <label for="login-password" class="dash-label">{{ __('account.fields.password') }}</label>
                <a href="{{ route('password.request') }}" class="text-sm font-semibold text-accent hover:underline">{{ __('account.login.forgot') }}</a>
            </div>
            <div class="auth-field mt-2">
                <x-line-icon name="lock" class="auth-field-icon size-[1.125rem]" />
                <input type="password" id="login-password" name="password" autocomplete="current-password" required
                    class="{{ $field }} auth-input-toggle" @error('password') aria-invalid="true" aria-describedby="login-password-error" @enderror>
                <button type="button" class="auth-field-toggle" data-password-toggle="login-password" aria-controls="login-password" aria-pressed="false" hidden>
                    <x-line-icon name="eye" class="size-[1.125rem]" data-toggle-show />
                    <x-line-icon name="eye-off" class="size-[1.125rem]" data-toggle-hide hidden />
                    <span class="sr-only" data-toggle-show>{{ __('account.login.show_password') }}</span>
                    <span class="sr-only" data-toggle-hide hidden>{{ __('account.login.hide_password') }}</span>
                </button>
            </div>
            @error('password')<p id="login-password-error" class="dash-error" role="alert">{{ $message }}</p>@enderror
        </div>

        <label class="flex min-h-9 items-center gap-3 text-sm text-fg">
            <input type="checkbox" name="remember" value="1" class="dash-checkbox" @checked(old('remember'))>
            {{ __('account.login.remember') }}
        </label>

        <x-button type="submit" size="lg" class="group w-full">
            {{ __('account.login.button') }}
            <x-line-icon name="arrow-right" class="size-4 transition-transform duration-200 group-hover:translate-x-1" />
        </x-button>
    </form>

    <div class="mt-8 grid gap-2 border-t border-line pt-6">
        <a href="{{ route('join') }}" class="auth-alt">
            <span class="min-w-0">
                <span class="block text-sm text-muted">{{ __('account.login.not_joined') }}</span>
                <span class="block font-semibold text-fg">{{ __('ui.cta.join') }}</span>
            </span>
            <x-line-icon name="arrow-right" class="auth-alt-arrow size-4" />
        </a>
        <a href="{{ route('password.request') }}" class="auth-alt">
            <span class="min-w-0">
                <span class="block text-sm text-muted">{{ __('account.login.first_time') }}</span>
                <span class="block font-semibold text-fg">{{ __('account.login.set_password') }}</span>
            </span>
            <x-line-icon name="arrow-right" class="auth-alt-arrow size-4" />
        </a>
    </div>
</x-layouts.account-simple>
