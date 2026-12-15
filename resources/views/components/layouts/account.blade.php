{{--
    Candidate dashboard layout (Phase 11): the same format as the Filament admin
    (resources/css/filament/admin/theme.css), in the admin's colours and font.

    <x-layouts.account page="profile" :title="__('account.nav.profile')">...</x-layouts.account>

    page      the current section, for the menu: overview, inbox, profile,
              background, cv, applications, alerts, security or data
    title     the page heading and browser title
    intro     optional line under the heading
    livewire  true on pages with a Livewire component (profile, background, CV, security)

    Like the admin: a floating glass top bar (brand, language, the candidate's
    menu with theme and log out) and the menu as a slim glass icon rail on the
    left that opens on hover or keyboard focus (large screens) or slides in
    from the menu button (small screens). Never indexed or cached (AccountPage).
--}}
@props([
    'page',
    'title',
    'intro' => null,
    'livewire' => false,
])

@use('App\Support\Account\AccountUrls')
@use('Filament\Support\Icons\Heroicon')

@php
    $candidate = auth('candidate')->user();
    $locale = app()->getLocale();

    $icon = fn (Heroicon $name, string $class = 'dash-side-icon') => \Filament\Support\generate_icon_html(
        $name,
        attributes: new \Illuminate\View\ComponentAttributeBag(['class' => $class, 'aria-hidden' => 'true']),
    );

    // The menu, in groups like the admin's sidebar. [key, url, icon, current?]
    $groups = [
        null => [
            ['overview', AccountUrls::to('account'), Heroicon::OutlinedHome],
            // Phase 11 addition: copies of the emails sent to the candidate.
            ['inbox', AccountUrls::to('account_inbox'), Heroicon::OutlinedInbox],
        ],
        'profile' => [
            ['profile', AccountUrls::to('account_profile'), Heroicon::OutlinedUser],
            ['background', AccountUrls::to('account_background'), Heroicon::OutlinedAcademicCap],
            ['cv', AccountUrls::to('account_cv'), Heroicon::OutlinedDocumentText],
        ],
        'jobs' => [
            ['applications', AccountUrls::to('account_applications'), Heroicon::OutlinedBriefcase],
            ['alerts', AccountUrls::to('account_alerts'), Heroicon::OutlinedBell],
            ['roles', url($locale.'/'.trans('routes.careers', [], $locale)), Heroicon::OutlinedMagnifyingGlass],
        ],
        'account' => [
            ['security', AccountUrls::to('account_security'), Heroicon::OutlinedShieldCheck],
            ['data', AccountUrls::to('account_data'), Heroicon::OutlinedCircleStack],
            ['website', route('home'), Heroicon::OutlinedGlobeAlt],
        ],
    ];

    // Unread messages in the inbox (Phase 11 addition): shown on the menu and the top bar.
    $unread = $candidate ? $candidate->messages()->unread()->count() : 0;
    $unreadLabel = trans_choice('account.inbox.unread_count', $unread, ['count' => $unread]);

    $initials = collect(preg_split('/\s+/', trim((string) $candidate?->name)))
        ->filter()
        ->map(fn (string $part) => mb_strtoupper(mb_substr($part, 0, 1)))
        ->take(2)
        ->implode('');
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" data-theme="dark" class="account-html">
<head>
    <meta charset="utf-8">
    {{-- Set the theme before anything paints (same as the public site). --}}
    <script nonce="{{ Vite::cspNonce() }}">
        (function(){try{var t=localStorage.getItem('theme');
        if(!t){t=matchMedia('(prefers-color-scheme: dark)').matches?'dark':'light'}
        document.documentElement.dataset.theme=t}catch(e){document.documentElement.dataset.theme='dark'}})();
    </script>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} | {{ __('account.brand') }}</title>
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#e6ebf1" media="(prefers-color-scheme: light)">
    <meta name="theme-color" content="#070b12" media="(prefers-color-scheme: dark)">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    {{-- The admin's font: Inter, self-hosted by Filament (public/fonts/filament). --}}
    <link rel="stylesheet" href="{{ asset('fonts/filament/filament/inter/index.css') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @if ($livewire)
        @livewireStyles
    @endif
</head>
<body class="account-body">
    <a href="#main" class="skip-link rounded-md bg-accent px-4 py-3 text-sm font-semibold text-accent-contrast">
        {{ __('ui.skip_link') }}
    </a>

    {{-- Top bar --}}
    <div class="dash-topbar-ctn">
        <div class="dash-topbar dash-glass">
            <button type="button" class="dash-icon-btn lg:hidden" data-dash-menu aria-controls="dash-sidebar" aria-expanded="false">
                {{ $icon(Heroicon::OutlinedBars3, 'size-6') }}
                <span class="sr-only">{{ __('account.menu.open') }}</span>
            </button>

            <a href="{{ AccountUrls::to('account') }}" class="dash-brand" aria-label="{{ __('account.brand') }}"><x-brand-logo class="h-7"><span class="sm:hidden">{{ __('account.brand_short') }}</span><span class="max-sm:hidden">{{ __('account.brand') }}</span></x-brand-logo></a>

            <div class="ml-auto flex items-center gap-2">
                @include('partials.language-switch')

                <a href="{{ AccountUrls::to('account_inbox') }}" class="dash-icon-btn dash-inbox-btn" @if ($page === 'inbox') aria-current="page" @endif>
                    {{ $icon(Heroicon::OutlinedInbox, 'size-6') }}
                    <span class="sr-only">{{ __('account.nav.inbox') }}@if ($unread > 0): {{ $unreadLabel }}@endif</span>
                    @if ($unread > 0)
                        <span class="dash-inbox-count" aria-hidden="true">{{ $unread > 99 ? '99+' : $unread }}</span>
                    @endif
                </a>

                {{-- The candidate's menu, like the admin's user menu. --}}
                <details class="dash-user-menu" data-dash-user-menu>
                    <summary class="dash-avatar" aria-label="{{ __('account.menu.user') }}">
                        <span aria-hidden="true">{{ $initials }}</span>
                    </summary>
                    <div class="dash-dropdown">
                        <div class="dash-dropdown-header">
                            <p class="truncate text-sm font-semibold text-fg">{{ $candidate?->name }}</p>
                            <p class="truncate text-xs text-muted">{{ $candidate?->email }}</p>
                        </div>
                        <div class="dash-dropdown-list">
                            <a href="{{ AccountUrls::to('account_profile') }}" class="dash-dropdown-item">
                                {{ $icon(Heroicon::OutlinedUser, 'dash-dropdown-icon') }}
                                {{ __('account.nav.profile') }}
                            </a>
                            <button type="button" class="dash-dropdown-item" data-theme-toggle aria-pressed="false">
                                <span class="theme-icon-sun">{{ $icon(Heroicon::OutlinedSun, 'dash-dropdown-icon') }}</span>
                                <span class="theme-icon-moon">{{ $icon(Heroicon::OutlinedMoon, 'dash-dropdown-icon') }}</span>
                                {{ __('ui.theme.toggle') }}
                            </button>
                        </div>
                        <form method="POST" action="{{ AccountUrls::to('account_logout') }}" class="dash-dropdown-list">
                            @csrf
                            <button type="submit" class="dash-dropdown-item">
                                {{ $icon(Heroicon::OutlinedArrowLeftOnRectangle, 'dash-dropdown-icon') }}
                                {{ __('account.logout.button') }}
                            </button>
                        </form>
                    </div>
                </details>
            </div>
        </div>
    </div>

    {{-- Menu: the slim icon rail (large screens), a slide-in panel (small screens). --}}
    <div class="dash-sidebar-overlay" data-dash-overlay hidden></div>
    <aside id="dash-sidebar" class="dash-sidebar dash-glass" aria-label="{{ __('account.nav.label') }}">
        <nav class="dash-sidebar-nav">
            @foreach ($groups as $group => $items)
                <div class="dash-side-group">
                    @if ($group)
                        <p class="dash-side-group-label">{{ __("account.nav.groups.{$group}") }}</p>
                    @endif
                    <ul class="dash-side-list" role="list">
                        @foreach ($items as [$key, $href, $itemIcon])
                            <li>
                                <a href="{{ $href }}" class="dash-side-link" @if ($page === $key) aria-current="page" @endif>
                                    {{ $icon($itemIcon) }}
                                    <span class="dash-side-label">{{ __("account.nav.{$key}") }}</span>
                                    @if ($key === 'inbox' && $unread > 0)
                                        <span class="dash-side-count" aria-hidden="true">{{ $unread > 99 ? '99+' : $unread }}</span>
                                        <span class="sr-only">: {{ $unreadLabel }}</span>
                                    @endif
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </nav>
    </aside>

    <div class="dash-main-ctn">
        <main id="main" tabindex="-1" class="dash-main focus:outline-none">
            <header class="dash-header">
                <h1 class="dash-heading">{{ $title }}</h1>
                @if ($intro)
                    <p class="dash-subheading">{{ $intro }}</p>
                @endif
            </header>

            @if (session('status'))
                <div class="dash-glass mt-6 flex items-start gap-3 p-4" role="status">
                    <x-line-icon name="check" class="mt-0.5 size-5 text-accent" />
                    <p class="text-sm text-fg">{{ session('status') }}</p>
                </div>
            @endif

            <div class="mt-8">
                {{ $slot }}
            </div>
        </main>
    </div>

    {{--
        The rail opens while the pointer is on it or focus is in it (large screens),
        like the admin (resources/views/filament/admin/sidebar-peek.blade.php).
        Small screens: the menu button slides the panel in; Escape or the overlay closes it.
    --}}
    <script nonce="{{ Vite::cspNonce() }}">
        (() => {
            const body = document.body;
            const sidebar = document.getElementById('dash-sidebar');
            const overlay = document.querySelector('[data-dash-overlay]');
            const button = document.querySelector('[data-dash-menu]');
            const desktop = window.matchMedia('(min-width: 64rem)');
            const inRail = (node) => node instanceof Element && sidebar.contains(node);
            let timer = 0;
            let wanted = false;

            const peek = (open, delay) => {
                if (open === wanted) return;
                wanted = open;
                clearTimeout(timer);
                timer = setTimeout(() => body.classList.toggle('dash-rail-open', open && desktop.matches), delay);
            };

            document.addEventListener('pointerover', (event) => {
                if (event.pointerType !== 'touch' && inRail(event.target)) peek(true, 120);
            });
            document.addEventListener('pointerout', (event) => {
                if (inRail(event.target) && !inRail(event.relatedTarget)) peek(false, 200);
            });
            document.addEventListener('focusin', (event) => inRail(event.target) && desktop.matches && peek(true, 0));
            document.addEventListener('focusout', (event) => {
                if (inRail(event.target) && !inRail(event.relatedTarget)) peek(false, 0);
            });

            const drawer = (open) => {
                body.classList.toggle('dash-drawer-open', open);
                overlay.hidden = !open;
                button.setAttribute('aria-expanded', String(open));
                if (open) sidebar.querySelector('a')?.focus();
            };

            button.addEventListener('click', () => drawer(!body.classList.contains('dash-drawer-open')));
            overlay.addEventListener('click', () => drawer(false));
            desktop.addEventListener('change', () => { drawer(false); peek(false, 0); });

            // The candidate's menu closes on a click outside it or on Escape.
            const menu = document.querySelector('[data-dash-user-menu]');
            document.addEventListener('click', (event) => {
                if (menu.open && !menu.contains(event.target)) menu.open = false;
            });

            document.addEventListener('keydown', (event) => {
                if (event.key !== 'Escape') return;
                if (body.classList.contains('dash-drawer-open')) { drawer(false); button.focus(); }
                if (menu.open) { menu.open = false; menu.querySelector('summary').focus(); }
                peek(false, 0);
            });
        })();
    </script>

    @if ($livewire)
        @livewireScripts
    @endif
</body>
</html>
