{{--
    Public footer.
    1. A closing line with the two main actions (hidden on the Join page itself),
       then a slowly scrolling strip of NOBARI's areas of work.
    2. Four columns: brand + social, Company, Opportunities, Contact.
       The page links are split into two short groups instead of one long list.
       Under them, the name drawn very large and outlined.
    3. A slim bar: copyright, legal links, language switch.
    Phase 11 redesign: the closing line, the strip and the large name animate in
    on scroll (resources/css/closing.css, initReveal in app.js).
--}}
@php
    // Logo links home, so Home is not repeated here.
    $columns = [
        'company' => ['about', 'what_we_do', 'why_nobari', 'contact'],
        'opportunities' => ['careers', 'join', 'faqs'],
    ];

    // Edited by super_admin at /admin/settings.
    $site = app(\App\Settings\SiteSettings::class);
    $socialLinks = array_values(array_filter(
        $site->social_links,
        fn ($link) => filled($link['url'] ?? null) && \App\Support\SocialNetwork::tryFrom($link['network'] ?? '') !== null,
    ));

    $linkClass = 'group inline-flex min-h-11 items-center gap-2 text-sm text-fg/80 transition-colors duration-200 hover:text-fg';
@endphp

<footer class="relative mt-24 overflow-hidden border-t border-line">
    {{-- Short accent segment on the top rule. --}}
    <span class="absolute top-0 left-4 h-px w-16 -translate-y-px bg-accent sm:left-6 lg:left-[max(2rem,calc((100%-80rem)/2+2rem))]" aria-hidden="true"></span>

    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">

        {{-- 1. Closing line --}}
        {{-- Phase 11 redesign: a larger statement whose words rise in on scroll (closing.css). --}}
        @unless (request()->routeIs('join'))
            @php($titleWords = count(preg_split('/\s+/u', trim(__('ui.footer.cta_title')), -1, PREG_SPLIT_NO_EMPTY)))
            <div class="footer-closing flex flex-col gap-10 py-16 lg:flex-row lg:items-end lg:justify-between lg:py-24" data-reveal>
                <div class="max-w-3xl">
                    <p class="label-mono flex items-center gap-3 text-accent">
                        <span class="reveal-rule" aria-hidden="true"></span>
                        {{ __('ui.footer.cta_label') }}
                    </p>
                    <p class="footer-closing-title mt-6">
                        <x-reveal-words :text="__('ui.footer.cta_title')" :start="1" />
                    </p>
                </div>
                <div class="reveal-item flex flex-wrap gap-3 lg:shrink-0" style="--i: {{ $titleWords + 1 }}">
                    <x-button :href="route('join')" size="lg" class="group">
                        {{ __('ui.cta.join') }}
                        <x-line-icon name="arrow-right" class="size-4 transition-transform duration-200 ease-out group-hover:translate-x-1" />
                    </x-button>
                    <x-button :href="route('careers')" variant="ghost" size="lg">{{ __('ui.cta.explore') }}</x-button>
                </div>
            </div>
        @endunless
    </div>

    {{-- Phase 11 addition: NOBARI's areas of work, scrolling slowly across the page (decorative). --}}
    <div class="footer-ticker" aria-hidden="true">
        <div class="footer-ticker-track">
            @foreach (range(1, 3) as $copy)
                <ul class="footer-ticker-list">
                    @foreach (__('ui.footer.ticker') as $item)
                        <li>{{ $item }}</li>
                    @endforeach
                </ul>
            @endforeach
        </div>
    </div>

    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">

        {{-- 2. Columns --}}
        <div class="grid grid-cols-2 gap-x-6 gap-y-12 py-14 md:grid-cols-12 md:gap-x-8">

            <div class="col-span-2 md:col-span-12 lg:col-span-4 lg:pr-8">
                {{-- Phase 11 addition: the uploaded logo (Admin → Settings), else the text wordmark. --}}
                <a href="{{ route('home') }}" aria-label="{{ __('ui.brand.home_link') }}" class="inline-flex items-baseline gap-2 rounded-md">
                    <x-brand-logo class="h-9">
                        <span class="text-lg font-extrabold tracking-tight text-fg">{{ __('ui.brand.name') }}</span>
                        <span class="label-mono text-[0.6875rem] text-muted">{{ __('ui.brand.descriptor') }}</span>
                    </x-brand-logo>
                </a>
                <p class="mt-5 max-w-xs leading-relaxed text-muted">{{ __('ui.footer.tagline') }}</p>

                @if ($socialLinks)
                    <ul class="mt-6 flex flex-wrap gap-2" aria-label="{{ __('ui.footer.social_label') }}">
                        @foreach ($socialLinks as $link)
                            <li>
                                <a href="{{ $link['url'] }}" rel="me noopener" class="inline-flex h-11 items-center rounded-full border border-line px-4 text-xs font-medium text-fg/80 transition-colors duration-200 hover:border-accent hover:text-accent">
                                    {{ \App\Support\SocialNetwork::from($link['network'])->label() }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            @foreach ($columns as $key => $pages)
                <nav @class(['md:col-span-4', 'lg:col-span-2' => $loop->first, 'lg:col-span-3' => ! $loop->first]) aria-labelledby="footer-{{ $key }}">
                    <h2 id="footer-{{ $key }}" class="label-mono text-muted">{{ __("ui.footer.{$key}_heading") }}</h2>
                    <ul class="mt-4 grid">
                        @foreach ($pages as $page)
                            <li>
                                <a href="{{ route($page) }}" class="{{ $linkClass }}">
                                    <span class="h-px w-0 bg-accent transition-all duration-200 group-hover:w-3" aria-hidden="true"></span>
                                    {{ __("ui.nav.{$page}") }}
                                </a>
                            </li>
                        @endforeach
                        @if ($key === 'opportunities')
                            <li>
                                <a href="{{ route('account') }}" class="{{ $linkClass }}">
                                    <span class="h-px w-0 bg-accent transition-all duration-200 group-hover:w-3" aria-hidden="true"></span>
                                    {{ __('account.header_link') }}
                                </a>
                            </li>
                        @endif
                    </ul>
                </nav>
            @endforeach

            {{-- A plain group, not a region: on /contact a "Contact" region would repeat the page's own (Phase 10). --}}
            <div class="col-span-2 md:col-span-4 lg:col-span-3" role="group" aria-labelledby="footer-contact">
                <h2 id="footer-contact" class="label-mono text-muted">{{ __('ui.footer.contact_heading') }}</h2>
                <ul class="mt-4 grid">
                    <li>
                        <a href="mailto:{{ $site->contact_email }}" class="{{ $linkClass }} break-all">
                            <x-line-icon name="mail" class="size-4 text-muted transition-colors duration-200 group-hover:text-accent" />
                            <span><span class="sr-only">{{ __('ui.footer.email') }}:&nbsp;</span>{{ $site->contact_email }}</span>
                        </a>
                    </li>
                    @if ($site->phoneHref())
                        <li>
                            <a href="{{ $site->phoneHref() }}" class="{{ $linkClass }}">
                                <x-line-icon name="phone" class="size-4 text-muted transition-colors duration-200 group-hover:text-accent" />
                                <span><span class="sr-only">{{ __('ui.footer.phone') }}:&nbsp;</span>{{ $site->phone }}</span>
                            </a>
                        </li>
                    @endif
                    @if ($site->whatsappUrl())
                        <li>
                            <a href="{{ $site->whatsappUrl() }}" rel="noopener" class="{{ $linkClass }}">
                                <x-line-icon name="message-circle" class="size-4 text-muted transition-colors duration-200 group-hover:text-accent" />
                                {{ __('ui.footer.whatsapp') }}
                            </a>
                        </li>
                    @endif
                </ul>
                @if (filled($site->address))
                    <div class="mt-3 flex gap-2 text-sm text-muted">
                        <x-line-icon name="map-pin" class="mt-0.5 size-4" />
                        <address class="leading-relaxed not-italic">{!! nl2br(e($site->address)) !!}</address>
                    </div>
                @endif
            </div>
        </div>

        {{-- Phase 11 addition: the name, very large and outlined, its letters rising in one by one (decorative). --}}
        <div class="footer-wordmark" data-reveal aria-hidden="true">
            @foreach (mb_str_split(__('ui.brand.name')) as $index => $letter)
                <span style="--i: {{ $index }}">{{ $letter }}</span>
            @endforeach
        </div>
    </div>

    {{-- 3. Bottom bar --}}
    <div class="border-t border-line">
        <div class="mx-auto flex max-w-7xl flex-col gap-3 px-4 py-5 text-sm text-muted sm:px-6 lg:flex-row lg:items-center lg:gap-8 lg:px-8">
            <p class="lg:mr-auto">{{ __('ui.footer.copyright', ['year' => now()->year]) }}</p>

            <nav aria-labelledby="footer-legal">
                <h2 id="footer-legal" class="sr-only">{{ __('ui.footer.legal_heading') }}</h2>
                <ul class="flex flex-wrap items-center gap-x-6">
                    @foreach (\App\Support\Navigation::LEGAL as $page)
                        <li>
                            <a href="{{ route($page) }}" class="inline-flex min-h-11 items-center transition-colors duration-200 hover:text-fg">
                                {{ __("ui.legal.{$page}") }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </nav>

            <div class="flex items-center gap-3 lg:border-l lg:border-line lg:pl-6">
                @include('partials.language-switch')
            </div>
        </div>
    </div>
</footer>
