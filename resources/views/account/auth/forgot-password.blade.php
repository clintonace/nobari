{{--
    "Set or reset your password" (Phase 11): App\Http\Controllers\Account\PasswordLinkController.
    The same answer for every address, so the page never reveals who has an account. noindex.
--}}
@php
    $field = 'dash-input mt-2';
@endphp

<x-layouts.account-simple :title="__('account.forgot.title')" :intro="__('account.forgot.intro')">
    @if (session('status'))
        <p class="mb-6 flex gap-3 rounded-lg border border-accent/40 bg-accent/10 p-4 text-sm text-fg" role="status">
            <x-line-icon name="mail" class="size-5 shrink-0 text-accent" />
            {{ session('status') }}
        </p>
    @endif

    <form method="POST" action="{{ route('password.email') }}" class="space-y-6" novalidate>
        @csrf
        <div>
            <label for="forgot-email" class="dash-label">{{ __('account.fields.email') }}</label>
            <input type="email" id="forgot-email" name="email" value="{{ old('email') }}" autocomplete="email" required autofocus
                class="{{ $field }}" @error('email') aria-invalid="true" aria-describedby="forgot-email-error" @enderror>
            @error('email')<p id="forgot-email-error" class="dash-error" role="alert">{{ $message }}</p>@enderror
        </div>

        <x-button type="submit" class="w-full">{{ __('account.forgot.button') }}</x-button>
    </form>

    <p class="mt-6 text-center text-sm">
        <a href="{{ route('login') }}" class="font-semibold text-accent hover:underline">{{ __('account.forgot.back') }}</a>
    </p>
</x-layouts.account-simple>
