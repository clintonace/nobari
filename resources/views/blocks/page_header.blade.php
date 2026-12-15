{{--
    Opening of every page except home: label, the page's H1 and a lead line.

    Phase 11 redesign: the heading rises in as the page opens, a quiet
    network drawing (thin lines and nodes) draws itself in on the right, and an
    "On this page" card over it links to the page's sections when there are two
    or more (resources/css/pages.css).

    Phase 11 addition: with a photo of people (image), the photo stands on the
    right instead (below the text on phones), faded at the bottom.
--}}
@php
    $person = filled($data['image'] ?? null) ? \App\Models\MediaAsset::query()->find($data['image']) : null;
    $hasPerson = $person?->image() !== null;

    // The sections further down the page that have a heading (their H2 has id="section-N").
    $contents = collect($page->blocks())
        ->filter(fn ($block, $at) => $at > $position && in_array($block['type'] ?? null, ['text', 'cards', 'steps', 'faqs', 'opportunities', 'cta'], true))
        ->map(fn ($block) => $block['type'] === 'cta'
            ? ($block['data']['heading'] ?? null)
            : (($block['data']['label'] ?? null) ?: ($block['data']['heading'] ?? null)))
        ->filter(fn ($title) => filled($title));
    $showContents = ! $hasPerson && $contents->count() >= 2;

    $heading = $data['heading'] ?? $page->title;
@endphp

<section class="page-hero mx-auto max-w-7xl px-4 pt-14 pb-10 sm:px-6 sm:pt-24 sm:pb-14 lg:px-8" aria-labelledby="page-title">
    @unless ($hasPerson)
        {{-- A sparse network: thin lines drawing in, nodes appearing, two accent points. Decorative. --}}
        <x-network-art />
    @endunless

    <div @class(['lg:grid lg:grid-cols-12 lg:items-end lg:gap-12'])>
        <div @class(['lg:col-span-7' => $hasPerson, 'lg:col-span-8' => ! $hasPerson])>
            @if (filled($data['label'] ?? null))
                <p class="page-hero-in label-mono flex items-center gap-3 text-accent">
                    <span class="page-hero-rule" aria-hidden="true"></span>
                    <span>{{ $data['label'] }}</span>
                </p>
            @endif
            {{-- Kept as one piece of text (search engines, screen readers); it rises in as a whole. --}}
            <h1 id="page-title" class="page-hero-title mt-6 font-bold text-fg">{{ $heading }}</h1>
            @if (filled($data['lead'] ?? null))
                <p class="page-hero-in mt-7 max-w-2xl text-lg leading-relaxed text-muted sm:text-xl" style="--d: 350ms">{{ $data['lead'] }}</p>
            @endif
        </div>

        @if ($hasPerson)
            <div class="lg:col-span-5">
                <x-person :asset="$person" class="header-person person-glow" fade priority sizes="(min-width: 1024px) 22rem, 55vw" />
            </div>
        @elseif ($showContents)
            <nav class="page-toc page-hero-in glass mt-10 lg:col-span-4 lg:mt-0" style="--d: 500ms" aria-labelledby="page-toc-title">
                <p id="page-toc-title" class="label-mono text-muted">{{ __('ui.page.on_this_page') }}</p>
                <ol class="mt-3" role="list">
                    @foreach ($contents as $at => $title)
                        <li>
                            <a href="#section-{{ $at }}" class="page-toc-link">
                                <span class="page-toc-dot" aria-hidden="true"></span>
                                <span class="min-w-0 line-clamp-2">{{ $title }}</span>
                                <x-line-icon name="arrow-right" class="page-toc-arrow size-4" />
                            </a>
                        </li>
                    @endforeach
                </ol>
            </nav>
        @endif
    </div>
</section>
