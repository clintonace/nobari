{{--
    Sticky glass header. Goes solid after 24px of scroll (data-scrolled, set in app.js).
    Phase 11 addition: it also shrinks on scroll. At the top of the page the bar is
    taller and the logo larger; once scrolled the bar slims down, the logo shrinks
    and the "Pro Services" descriptor fades away (.site-header in app.css).
    Desktop nav from 1280px (xl); below that, the hamburger menu.
    Phase 11: a "My account" link (candidate dashboard). The same for everyone,
    so cached pages stay the same for guests and logged-in candidates.
--}}
@php
    $mainNav = \App\Support\Navigation::MAIN;
@endphp

<header data-site-header class="site-header sticky top-0 z-40 px-3 pt-3 sm:px-4">
    <div class="site-header-bar glass mx-auto flex max-w-7xl items-center gap-2 pr-2 pl-4 sm:gap-3 sm:pl-5">

        {{-- Wordmark --}}
        {{-- Phase 11 addition: the uploaded logo (Admin → Settings), else the text wordmark. --}}
        {{-- Drawn at its large size; scrolling scales it down (no reflow, so the nav stays put). --}}
        {{-- As tall as the buttons (h-11), so the bar's height comes from its padding alone. --}}
        <a href="{{ route('home') }}" aria-label="{{ __('ui.brand.home_link') }}" class="site-brand mr-auto flex h-11 shrink-0 items-center rounded-md xl:mr-4">
            <x-brand-logo class="h-11">
                <span class="flex items-baseline gap-2">
                    <span class="text-[1.625rem] leading-8 font-extrabold tracking-tight text-fg">{{ __('ui.brand.name') }}</span>
                    <span class="site-brand-descriptor label-mono hidden text-[0.75rem] text-muted sm:inline">{{ __('ui.brand.descriptor') }}</span>
                </span>
            </x-brand-logo>
        </a>

        {{-- Desktop navigation --}}
        <nav class="mr-auto hidden xl:block" aria-label="{{ __('ui.nav.label') }}">
            <ul class="flex items-center">
                @foreach ($mainNav as $page)
                    @php($active = request()->routeIs($page))
                    <li>
                        <a
                            href="{{ route($page) }}"
                            @if ($active) aria-current="page" @endif
                            @class([
                                'relative inline-flex h-11 items-center rounded-md px-2.5 text-sm font-medium transition-colors duration-200',
                                'text-fg after:absolute after:inset-x-2.5 after:bottom-1.5 after:h-0.5 after:rounded-full after:bg-accent' => $active,
                                'text-muted hover:text-fg' => ! $active,
                            ])
                        >{{ __("ui.nav.{$page}") }}</a>
                    </li>
                @endforeach
            </ul>
        </nav>

        {{-- Controls --}}
        <a href="{{ route('account') }}" class="inline-flex size-11 items-center justify-center rounded-md text-muted transition-colors duration-200 hover:text-fg" title="{{ __('account.header_link') }}">
            <x-line-icon name="users" class="size-5" />
            <span class="sr-only">{{ __('account.header_link') }}</span>
        </a>
        @include('partials.language-switch')
        @include('partials.theme-toggle')

        {{-- Wrapper controls visibility: the button's own inline-flex would override `hidden`. --}}
        <div class="hidden sm:block">
            <x-button :href="route('join')">
                <span class="2xl:hidden">{{ __('ui.cta.join_short') }}</span>
                <span class="hidden 2xl:inline">{{ __('ui.cta.join') }}</span>
            </x-button>
        </div>

        <button
            type="button"
            data-menu-toggle
            aria-controls="mobile-menu"
            aria-expanded="false"
            class="inline-flex size-11 items-center justify-center rounded-md text-fg xl:hidden"
        >
            <span class="sr-only">{{ __('ui.menu.toggle') }}</span>
            <svg data-icon-open class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" aria-hidden="true">
                <path d="M4 6h16M4 12h16M4 18h16"/>
            </svg>
            <svg data-icon-close hidden class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" aria-hidden="true">
                <path d="M18 6 6 18M6 6l12 12"/>
            </svg>
        </button>
    </div>

    {{-- Mobile menu --}}
    <div id="mobile-menu" hidden class="glass mx-auto mt-2 max-w-7xl p-3 xl:hidden">
        <nav aria-label="{{ __('ui.menu.label') }}">
            <ul class="grid gap-0.5">
                @foreach ($mainNav as $page)
                    @php($active = request()->routeIs($page))
                    <li>
                        <a
                            href="{{ route($page) }}"
                            @if ($active) aria-current="page" @endif
                            @class([
                                'flex min-h-12 items-center rounded-md px-3 text-base font-medium transition-colors duration-200',
                                'bg-fg/5 text-accent' => $active,
                                'text-fg hover:bg-fg/5' => ! $active,
                            ])
                        >{{ __("ui.nav.{$page}") }}</a>
                    </li>
                @endforeach
            </ul>
        </nav>
        <x-button :href="route('join')" size="lg" class="mt-3 w-full">{{ __('ui.cta.join') }}</x-button>
        <x-button :href="route('account')" variant="ghost" size="lg" class="mt-2 w-full">{{ __('account.header_link') }}</x-button>
    </div>
</header>
