{{--
    "My data" (Phase 11, App\Http\Controllers\Account\PrivacyController):
    download everything we hold (ZIP) and delete the account for good.
    Both need the password again; deleting also needs a tick.
--}}
@use('App\Support\Account\AccountUrls')

@php
    $field = 'dash-input mt-2';
    $download = $errors->getBag('download');
    $delete = $errors->getBag('delete');
    $locale = app()->getLocale();
@endphp

<x-layouts.account page="data" :title="__('account.data.title')" :intro="__('account.data.intro')">
    <div class="grid gap-6 lg:grid-cols-2">
        <section class="dash-glass p-6" aria-labelledby="download-title">
            <h2 id="download-title" class="text-base font-semibold text-fg">{{ __('account.data.download_title') }}</h2>
            <p class="mt-2 text-muted">{{ __('account.data.download_text') }}</p>

            <form method="POST" action="{{ AccountUrls::to('account_data_download') }}" class="mt-6" novalidate>
                @csrf
                <label for="download-password" class="text-sm font-semibold text-fg">{{ __('account.fields.password') }}</label>
                <input type="password" id="download-password" name="password" autocomplete="current-password" required class="{{ $field }}"
                    @if ($download->has('password')) aria-invalid="true" aria-describedby="download-password-error" @endif>
                @if ($download->has('password'))
                    <p id="download-password-error" class="mt-2 text-sm text-red-600 dark:text-red-400" role="alert">{{ $download->first('password') }}</p>
                @endif
                <x-button type="submit" class="mt-4">
                    <x-line-icon name="file-text" class="size-4" />
                    {{ __('account.data.download_button') }}
                </x-button>
            </form>
        </section>

        <section class="dash-glass p-6" aria-labelledby="delete-title">
            <h2 id="delete-title" class="text-base font-semibold text-fg">{{ __('account.data.delete_title') }}</h2>
            <p class="mt-2 text-muted">{{ __('account.data.delete_text') }}</p>

            <form method="POST" action="{{ AccountUrls::to('account_data') }}" class="mt-6" novalidate>
                @csrf
                @method('DELETE')
                <label for="delete-password" class="text-sm font-semibold text-fg">{{ __('account.fields.password') }}</label>
                <input type="password" id="delete-password" name="password" autocomplete="current-password" required class="{{ $field }}"
                    @if ($delete->has('password')) aria-invalid="true" aria-describedby="delete-password-error" @endif>
                @if ($delete->has('password'))
                    <p id="delete-password-error" class="mt-2 text-sm text-red-600 dark:text-red-400" role="alert">{{ $delete->first('password') }}</p>
                @endif

                <label class="mt-4 flex items-start gap-3 text-sm text-fg">
                    <input type="checkbox" name="confirm" value="1" class="mt-0.5 dash-checkbox shrink-0" required
                        @if ($delete->has('confirm')) aria-invalid="true" aria-describedby="delete-confirm-error" @endif>
                    <span>{{ __('account.data.delete_confirm') }}</span>
                </label>
                @if ($delete->has('confirm'))
                    <p id="delete-confirm-error" class="mt-2 text-sm text-red-600 dark:text-red-400" role="alert">{{ $delete->first('confirm') }}</p>
                @endif

                <button type="submit" class="mt-4 inline-flex h-9 items-center justify-center gap-1.5 rounded-lg bg-red-600 px-3 text-sm font-semibold text-white hover:bg-red-700 focus-visible:outline-2 focus-visible:outline-offset-3 focus-visible:outline-red-600">
                    {{ __('account.data.delete_button') }}
                </button>
            </form>
        </section>
    </div>

    <p class="mt-6 text-sm text-muted">
        {{ __('account.data.more') }}
        <a href="{{ url($locale.'/'.trans('routes.privacy', [], $locale)) }}" class="font-semibold text-fg underline decoration-accent underline-offset-4 hover:text-accent">{{ __('talent.renew.privacy') }}</a>
    </p>
</x-layouts.account>
