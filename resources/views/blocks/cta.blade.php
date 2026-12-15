{{--
    Closing call to action.
    Phase 11 redesign: one panel with the heading, text and button on the left
    and, on the right, the direct ways to reach NOBARI (email, phone and
    WhatsApp from Admin → Settings, plus the FAQs). The heading's words rise in
    when the panel scrolls into view, a thin accent light travels slowly around
    its border, and a soft highlight follows the pointer
    (resources/css/closing.css, initReveal and initSpotlight in app.js).

    With a photo of people (image), the right side shows them instead: they
    stand on the bottom of the panel and lean out over its top on large
    screens (.cta-band in resources/css/people.css), or stand below the text
    on phones.
--}}
@php
    $url = \App\Support\LinkTarget::url($data['button_target'] ?? null);
    $person = filled($data['image'] ?? null) ? \App\Models\MediaAsset::query()->find($data['image']) : null;
    $hasPerson = (bool) $person?->image();

    $site = app(\App\Settings\SiteSettings::class);
    $routes = array_values(array_filter([
        filled($site->contact_email) ? [
            'icon' => 'mail',
            'label' => __('ui.footer.email'),
            'value' => $site->contact_email,
            'href' => 'mailto:'.$site->contact_email,
        ] : null,
        $site->phoneHref() ? [
            'icon' => 'phone',
            'label' => __('ui.footer.phone'),
            'value' => $site->phone,
            'href' => $site->phoneHref(),
        ] : null,
        $site->whatsappUrl() ? [
            'icon' => 'message-circle',
            'label' => __('ui.footer.whatsapp'),
            'value' => $site->whatsapp_number,
            'href' => $site->whatsappUrl(),
            'rel' => 'noopener',
        ] : null,
        request()->routeIs('faqs') ? null : [
            'icon' => 'message',
            'label' => __('ui.nav.faqs'),
            'value' => __('ui.closing.faqs_hint'),
            'href' => route('faqs'),
        ],
    ]));

    $headingWords = count(preg_split('/\s+/u', trim((string) ($data['heading'] ?? '')), -1, PREG_SPLIT_NO_EMPTY));
@endphp

<section class="mx-auto max-w-7xl px-4 py-14 sm:px-6 sm:py-20 lg:px-8" @if (filled($data['heading'] ?? null)) aria-labelledby="section-{{ $position }}" @endif>
    <div @class(['cta-panel', 'cta-band' => $hasPerson]) data-reveal data-spotlight>
        <span class="cta-panel-beam" aria-hidden="true"></span>

        <div @class(['cta-panel-main', 'cta-band-text' => $hasPerson])>
            <p class="label-mono flex items-center gap-3 text-accent">
                <span class="reveal-rule" aria-hidden="true"></span>
                {{ __('ui.closing.label') }}
            </p>

            @if (filled($data['heading'] ?? null))
                <h2 id="section-{{ $position }}" class="cta-panel-heading mt-5">
                    <x-reveal-words :text="$data['heading']" :start="1" />
                </h2>
            @endif

            @if (filled($data['text'] ?? null))
                <p class="reveal-item mt-5 max-w-xl text-lg leading-relaxed text-muted" style="--i: {{ $headingWords + 1 }}">{{ $data['text'] }}</p>
            @endif

            @if ($url && filled($data['button_label'] ?? null))
                <div class="reveal-item mt-9" style="--i: {{ $headingWords + 2 }}">
                    <x-button :href="$url" size="lg" class="group">
                        {{ $data['button_label'] }}
                        <x-line-icon name="arrow-right" class="size-4 transition-transform duration-200 ease-out group-hover:translate-x-1" />
                    </x-button>
                </div>
            @endif
        </div>

        @if ($hasPerson)
            <x-person :asset="$person" class="cta-person" sizes="(min-width: 1024px) 24rem, 78vw" />
        @elseif ($routes)
            <div class="cta-panel-aside">
                <p class="reveal-item label-mono text-muted" style="--i: {{ $headingWords + 2 }}">{{ __('ui.closing.direct') }}</p>
                <ul class="cta-routes mt-4">
                    @foreach ($routes as $index => $route)
                        <li class="reveal-item" style="--i: {{ $headingWords + 3 + $index }}">
                            <a href="{{ $route['href'] }}" @if ($route['rel'] ?? null) rel="{{ $route['rel'] }}" @endif class="cta-route">
                                <span class="cta-route-icon" aria-hidden="true">
                                    <x-line-icon :name="$route['icon']" class="size-[1.125rem]" />
                                </span>
                                <span class="min-w-0">
                                    <span class="cta-route-label">{{ $route['label'] }}</span>
                                    <span class="cta-route-value">{{ $route['value'] }}</span>
                                </span>
                                <x-line-icon name="arrow-right" class="cta-route-arrow size-4" />
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>
</section>
