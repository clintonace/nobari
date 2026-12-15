{{--
    Choose a password (Phase 11): from the "Set your password" email, or right
    after confirming the email address (register-by-claim). Posts to Fortify's
    NewPasswordController with the token from the link. noindex.
--}}
@php
    $field = 'dash-input mt-2';
    $token = (string) $request->route('token');
    $email = (string) old('email', $request->query('email'));
@endphp

<x-layouts.account-simple :title="__('account.reset.title')" :intro="__('account.reset.intro')">
    <form method="POST" action="{{ route('password.update') }}" class="space-y-6" novalidate>
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <div>
            <label for="reset-email" class="dash-label">{{ __('account.fields.email') }}</label>
            <input type="email" id="reset-email" name="email" value="{{ $email }}" autocomplete="username" required
                class="{{ $field }}" @error('email') aria-invalid="true" aria-describedby="reset-email-error" @enderror>
            @error('email')<p id="reset-email-error" class="dash-error" role="alert">{{ $message }}</p>@enderror
        </div>

        <div>
            <label for="reset-password" class="dash-label">{{ __('account.fields.new_password') }}</label>
            <p id="reset-password-help" class="mt-1 text-sm text-muted">{{ __('account.password_help') }}</p>
            <input type="password" id="reset-password" name="password" autocomplete="new-password" required autofocus
                class="{{ $field }}" aria-describedby="reset-password-help{{ $errors->has('password') ? ' reset-password-error' : '' }}" @error('password') aria-invalid="true" @enderror>
            @error('password')<p id="reset-password-error" class="dash-error" role="alert">{{ $message }}</p>@enderror
        </div>

        <div>
            <label for="reset-password-confirmation" class="dash-label">{{ __('account.fields.password_confirmation') }}</label>
            <input type="password" id="reset-password-confirmation" name="password_confirmation" autocomplete="new-password" required class="{{ $field }}">
        </div>

        <x-button type="submit" class="w-full">{{ __('account.reset.button') }}</x-button>
    </form>
</x-layouts.account-simple>
