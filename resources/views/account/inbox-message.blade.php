{{--
    One message in the inbox (Phase 11 addition, App\Http\Controllers\Account\InboxController@show).
    The body is HTML the site built from the email's Markdown, with everything
    typed by a candidate or staff escaped (App\Mail\Contracts\HasInboxCopy),
    so it is printed as it is. The button only links to web addresses.
--}}
@use('App\Support\Account\AccountUrls')

@php
    $locale = app()->getLocale();
    $sent = $message->created_at->clone()->timezone(config('careers.timezone'))->locale($locale);
    $buttonUrl = $message->button_url && preg_match('~^https?://~i', $message->button_url) ? $message->button_url : null;
@endphp

<x-layouts.account page="inbox" :title="$message->subject">
    <p class="-mt-2 mb-4">
        <a href="{{ AccountUrls::to('account_inbox') }}" class="inline-flex min-h-11 items-center gap-2 text-sm font-semibold text-accent hover:underline">
            <x-line-icon name="arrow-left" class="size-4" />
            {{ __('account.inbox.back') }}
        </a>
    </p>

    <article class="dash-glass p-6 sm:p-8">
        <p class="text-sm text-muted">
            {{ __('account.inbox.from', ['name' => config('app.name')]) }}
            · <time datetime="{{ $message->created_at->toIso8601String() }}">{{ $sent->isoFormat('LLL') }}</time>
        </p>

        <div class="inbox-body mt-6 max-w-3xl">
            {!! $message->body !!}
        </div>

        @if ($buttonUrl && filled($message->button_label))
            <x-button :href="$buttonUrl" class="mt-6">{{ $message->button_label }}</x-button>
        @endif

        <p class="mt-8 border-t border-line pt-4 text-sm text-muted">{{ __('account.inbox.also_emailed', ['email' => $candidate->email]) }}</p>
    </article>
</x-layouts.account>
