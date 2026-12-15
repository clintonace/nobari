{{--
    Inbox (Phase 11 addition, App\Http\Controllers\Account\InboxController@index):
    copies of the emails the site sent the candidate, newest first; unread
    ones in bold with a dot. Styles: resources/css/account.css (Inbox).
--}}
@use('App\Support\Account\AccountUrls')

@php
    $locale = app()->getLocale();
    $timezone = config('careers.timezone');
    $when = function ($value) use ($locale, $timezone) {
        $local = $value->clone()->timezone($timezone)->locale($locale);

        return $local->isToday() ? $local->isoFormat('LT') : $local->isoFormat('ll');
    };
@endphp

<x-layouts.account page="inbox" :title="__('account.inbox.title')" :intro="__('account.inbox.intro')">
    @if ($messages->isEmpty())
        <div class="dash-glass p-6">
            <p class="text-fg">{{ __('account.inbox.empty') }}</p>
        </div>
    @else
        <ul class="inbox-list dash-glass" role="list">
            @foreach ($messages as $message)
                <li>
                    <a href="{{ AccountUrls::to('account_inbox_message', ['message' => $message->id]) }}" class="inbox-row" @unless ($message->isRead()) data-unread @endunless>
                        <span class="inbox-dot" aria-hidden="true"></span>
                        <span class="min-w-0 flex-1">
                            <span class="flex items-baseline justify-between gap-4">
                                <span class="inbox-subject line-clamp-2 sm:line-clamp-1">
                                    @unless ($message->isRead())<span class="sr-only">{{ __('account.inbox.unread') }}</span>@endunless
                                    {{ $message->subject }}
                                </span>
                                <time datetime="{{ $message->created_at->toIso8601String() }}" class="shrink-0 text-xs text-muted">{{ $when($message->created_at) }}</time>
                            </span>
                            <span class="mt-1 block truncate text-sm text-muted">{{ $message->preview() }}</span>
                        </span>
                    </a>
                </li>
            @endforeach
        </ul>

        @if ($messages->hasPages())
            <div class="mt-6">{{ $messages->links() }}</div>
        @endif
    @endif
</x-layouts.account>
