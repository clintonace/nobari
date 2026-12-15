{{--
    Four (or more) glass cards in a 2-column grid: an icon, title and one sentence.
    Phase 11 addition: an optional photo of people (image) stands on the bottom
    edge under the heading (large screens) or below the cards (phones).

    Phase 11 redesign of the inner pages (not the homepage's stacked cards, and
    not a section with a photo): the heading stays in view on the left while
    the cards pass; the cards form an uneven "bento" grid (wide, narrow,
    narrow, wide), rise in one after another as they scroll into view, and on
    hover lift slightly, light up their icon, draw an accent line along their
    top edge and follow the pointer with a soft highlight
    (resources/css/pages.css).
--}}
@php
    $headingId = 'section-'.$position;
    $stacked = isset($stackIndex); // homepage 01–03: sticky stacking card
    $person = filled($data['image'] ?? null) ? \App\Models\MediaAsset::query()->find($data['image']) : null;
    $hasPerson = $person?->image() !== null;
    $items = array_values($data['items'] ?? []);
@endphp

@if ($stacked || $hasPerson)
    <section @class(['mx-auto max-w-7xl px-4 sm:px-6 lg:px-8', 'py-14 sm:py-20' => ! $stacked, 'stack-card' => $stacked]) @if ($stacked) style="--stack-index: {{ $stackIndex }}" @endif @if (filled($data['heading'] ?? null)) aria-labelledby="{{ $headingId }}" @endif>
        <div @class(['grid lg:grid-cols-12 lg:gap-12', 'gap-10', 'stack-card-panel' => $stacked, 'relative' => $hasPerson])>
            <div @class(['lg:col-span-4', 'lg:pb-72' => $hasPerson])>
                @include('blocks.partials.heading', ['data' => $data, 'number' => $number, 'id' => $headingId])
                @include('blocks.partials.link', ['label' => $data['link_label'] ?? null, 'target' => $data['link_target'] ?? null])
            </div>

            <ul class="grid gap-4 sm:grid-cols-2 sm:gap-5 lg:col-span-8" role="list">
                @foreach ($items as $i => $item)
                    <li class="glass flex flex-col p-6 sm:p-7">
                        @if (filled($item['icon'] ?? null))
                            <x-line-icon :name="$item['icon']" class="mb-6 size-6 text-accent" />
                        @endif
                        <h3 class="text-lg font-semibold text-fg">{{ $item['title'] ?? '' }}</h3>
                        @if (filled($item['text'] ?? null))
                            <p class="mt-2 leading-relaxed text-muted">{{ $item['text'] }}</p>
                        @endif
                    </li>
                @endforeach
            </ul>

            @if ($hasPerson)
                <x-person :asset="$person" class="block-person block-person-start person-glow" :fade="! $stacked" sizes="(min-width: 1024px) 14rem, 62vw" />
            @endif
        </div>
    </section>
@else
    <section class="mx-auto max-w-7xl px-4 py-14 sm:px-6 sm:py-24 lg:px-8" @if (filled($data['heading'] ?? null)) aria-labelledby="{{ $headingId }}" @endif>
        <div class="grid gap-10 lg:grid-cols-12 lg:gap-12" data-reveal>
            <div class="lg:col-span-4">
                <div class="lg:sticky lg:top-32">
                    @if (filled($data['label'] ?? null))
                        <p class="label-mono flex items-center gap-3 text-accent">
                            <span class="reveal-rule" aria-hidden="true"></span>
                            <span>{{ $data['label'] }}</span>
                        </p>
                    @endif
                    @if (filled($data['heading'] ?? null))
                        <h2 id="{{ $headingId }}" class="section-title reveal-item mt-5 font-bold text-fg" style="--i: 1">{{ $data['heading'] }}</h2>
                    @endif
                    @if (filled($data['intro'] ?? null))
                        <p class="reveal-item mt-5 max-w-xl text-lg leading-relaxed text-muted" style="--i: 2">{{ $data['intro'] }}</p>
                    @endif
                    <div class="reveal-item" style="--i: 3">
                        @include('blocks.partials.link', ['label' => $data['link_label'] ?? null, 'target' => $data['link_target'] ?? null])
                    </div>
                </div>
            </div>

            <ul class="bento lg:col-span-8" role="list">
                @foreach ($items as $i => $item)
                    <li class="bento-card glass reveal-item" style="--i: {{ 3 + $i }}" data-spotlight>
                        @if (filled($item['icon'] ?? null))
                            <span class="bento-icon" aria-hidden="true">
                                <x-line-icon :name="$item['icon']" class="size-6" />
                            </span>
                        @endif
                        <div class="mt-auto pt-10">
                            <h3 class="text-xl font-semibold tracking-tight text-fg">{{ $item['title'] ?? '' }}</h3>
                            @if (filled($item['text'] ?? null))
                                <p class="mt-3 leading-relaxed text-muted">{{ $item['text'] }}</p>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>
@endif
