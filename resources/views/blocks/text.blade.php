{{--
    Text section: heading on the narrow left column, body and short highlight lines on the right.
    Phase 11 addition: an optional photo of people (image) stands on the bottom edge, on the right.

    Phase 11 redesign of the inner pages (not the homepage's stacked cards, and
    not a section with a photo): two alternating looks, so a page of text
    sections has rhythm (resources/css/pages.css).
      - "Editorial" (odd positions): the heading stays in view on the left
        while the text scrolls past; the first paragraph is set larger; the
        highlights become a list of statements between thin rules.
      - "Statement" (even positions): a thin rule, then the heading set large
        across the page, then the text below it on the right; the highlights
        become a two-column grid of statements.
    Everything fades and rises in as it scrolls into view (initReveal in app.js).
--}}
@php
    $headingId = 'section-'.$position;
    $stacked = isset($stackIndex); // homepage 01–03: sticky stacking card
    $person = filled($data['image'] ?? null) ? \App\Models\MediaAsset::query()->find($data['image']) : null;
    $hasPerson = $person?->image() !== null;
    $highlights = array_values(array_filter($data['highlights'] ?? [], fn ($highlight) => filled($highlight['text'] ?? null)));
    $statement = $position % 2 === 0;
@endphp

@if ($stacked || $hasPerson)
    <section @class(['mx-auto max-w-7xl px-4 sm:px-6 lg:px-8', 'py-14 sm:py-20' => ! $stacked, 'stack-card' => $stacked]) @if ($stacked) style="--stack-index: {{ $stackIndex }}" @endif @if (filled($data['heading'] ?? null)) aria-labelledby="{{ $headingId }}" @endif>
        <div @class(['grid lg:grid-cols-12 lg:gap-12', 'gap-8', 'stack-card-panel' => $stacked, 'relative' => $hasPerson])>
            <div class="lg:col-span-4">
                @include('blocks.partials.heading', ['data' => \Illuminate\Support\Arr::except($data, 'intro'), 'number' => $number, 'id' => $headingId])
            </div>

            <div @class(['lg:col-span-7 lg:col-start-6' => ! $hasPerson, 'lg:col-span-4 lg:col-start-5' => $hasPerson])>
                <x-markdown :text="$data['body'] ?? null" class="text-lg leading-relaxed text-muted" />

                @if ($highlights)
                    <ul class="mt-8 space-y-3" role="list">
                        @foreach ($highlights as $highlight)
                            <li class="border-l-2 border-accent pl-4 text-xl font-semibold text-fg">{{ $highlight['text'] }}</li>
                        @endforeach
                    </ul>
                @endif

                @include('blocks.partials.link', ['label' => $data['link_label'] ?? null, 'target' => $data['link_target'] ?? null])
            </div>

            @if ($hasPerson)
                <x-person :asset="$person" class="block-person block-person-end person-glow" :fade="! $stacked" sizes="(min-width: 1024px) 18rem, 62vw" />
            @endif
        </div>
    </section>
@elseif ($statement)
    {{-- "Statement": a rule, a large heading across the page, then the text below it on the right. --}}
    <section class="mx-auto max-w-7xl px-4 py-14 sm:px-6 sm:py-24 lg:px-8" @if (filled($data['heading'] ?? null)) aria-labelledby="{{ $headingId }}" @endif>
        <div class="text-statement grid gap-8 lg:grid-cols-12 lg:gap-x-12" data-reveal>
            <div class="statement-rule lg:col-span-12" aria-hidden="true"></div>
            @if (filled($data['label'] ?? null))
                <p class="label-mono flex items-center gap-3 text-accent lg:col-span-12">
                    <span class="reveal-rule" aria-hidden="true"></span>
                    <span>{{ $data['label'] }}</span>
                </p>
            @endif
            @if (filled($data['heading'] ?? null))
                <h2 id="{{ $headingId }}" class="statement-title reveal-item font-bold text-fg lg:col-span-10" style="--i: 1">{{ $data['heading'] }}</h2>
            @endif

            <div class="lg:col-span-7 lg:col-start-6 lg:mt-6">
                <x-markdown :text="$data['body'] ?? null" class="cms-lead reveal-item text-lg leading-relaxed text-muted" style="--i: 2" />

                @if ($highlights)
                    <ul class="statement-grid mt-10" role="list">
                        @foreach ($highlights as $index => $highlight)
                            <li class="reveal-item" style="--i: {{ 3 + $index }}">
                                <span class="statement-mark" aria-hidden="true"></span>
                                <span>{{ $highlight['text'] }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif

                <div class="reveal-item" style="--i: {{ 3 + count($highlights) }}">
                    @include('blocks.partials.link', ['label' => $data['link_label'] ?? null, 'target' => $data['link_target'] ?? null])
                </div>
            </div>
        </div>
    </section>
@else
    {{-- "Editorial": the heading stays in view on the left while the text scrolls past. --}}
    <section class="mx-auto max-w-7xl px-4 py-14 sm:px-6 sm:py-24 lg:px-8" @if (filled($data['heading'] ?? null)) aria-labelledby="{{ $headingId }}" @endif>
        <div class="text-editorial grid gap-10 lg:grid-cols-12 lg:gap-12" data-reveal>
            <div class="lg:col-span-5">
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
                </div>
            </div>

            <div class="lg:col-span-6 lg:col-start-7">
                <x-markdown :text="$data['body'] ?? null" class="cms-lead reveal-item text-lg leading-relaxed text-muted" style="--i: 2" />

                @if ($highlights)
                    <ul class="statement-list mt-10" role="list">
                        @foreach ($highlights as $index => $highlight)
                            <li class="reveal-item" style="--i: {{ 3 + $index }}">
                                <span class="statement-mark" aria-hidden="true"></span>
                                <span>{{ $highlight['text'] }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif

                <div class="reveal-item" style="--i: {{ 3 + count($highlights) }}">
                    @include('blocks.partials.link', ['label' => $data['link_label'] ?? null, 'target' => $data['link_target'] ?? null])
                </div>
            </div>
        </div>
    </section>
@endif
