{{--
    Homepage hero: the page's H1, two buttons and the dotted globe.
    The globe always has three floating chips. Phase 11 addition: with a photo
    of people (image, image_secondary), they stand in front of the globe.
--}}
@php
    $primary = \App\Support\LinkTarget::url($data['primary_target'] ?? null);
    $secondary = \App\Support\LinkTarget::url($data['secondary_target'] ?? null);
    $people = collect([$data['image'] ?? null, $data['image_secondary'] ?? null])
        ->filter()
        ->map(fn ($id) => \App\Models\MediaAsset::query()->find($id))
        ->filter(fn ($asset) => $asset?->image() !== null)
        ->values();
@endphp

<section data-hero class="relative isolate overflow-hidden" aria-labelledby="page-title">
    <div class="mx-auto grid max-w-7xl items-center gap-10 px-4 pt-14 pb-16 sm:px-6 sm:pt-24 sm:pb-24 lg:grid-cols-12 lg:px-8">
        <div class="lg:col-span-7">
            @if (filled($data['eyebrow'] ?? null))
                <x-section-label>{{ $data['eyebrow'] }}</x-section-label>
            @endif

            <h1 id="page-title" class="mt-5 text-display font-bold text-fg">{{ $data['heading'] ?? $page->title }}</h1>

            @if (filled($data['text'] ?? null))
                <p class="mt-6 max-w-2xl text-lg leading-relaxed text-muted">{{ $data['text'] }}</p>
            @endif

            @if (($primary && filled($data['primary_label'] ?? null)) || ($secondary && filled($data['secondary_label'] ?? null)))
                <div class="mt-10 flex flex-wrap gap-3">
                    @if ($primary && filled($data['primary_label'] ?? null))
                        <x-button :href="$primary" size="lg" data-track="hero-primary">{{ $data['primary_label'] }}</x-button>
                    @endif
                    @if ($secondary && filled($data['secondary_label'] ?? null))
                        <x-button :href="$secondary" variant="ghost" size="lg" data-track="hero-secondary">{{ $data['secondary_label'] }}</x-button>
                    @endif
                </div>
            @endif

            @if (filled($data['note'] ?? null))
                <p class="mt-5 text-sm text-muted">{{ $data['note'] }}</p>
            @endif
        </div>

        {{--
            The dotted globe with three floating chips; the people (image, image_secondary)
            stand in front of it when a photo is chosen. On phones the stage sits below the text.
            The globe is a canvas drawn by resources/js/globe.js after load.
        --}}
        <div class="lg:col-span-5">
            <div class="hero-stage">
                <div class="hero-stage-globe" aria-hidden="true">
                    <div data-globe class="globe relative aspect-square w-full" aria-hidden="true"></div>
                </div>
                @if ($people->isNotEmpty())
                    <div class="hero-people">
                        @if ($people->count() > 1)
                            <x-person :asset="$people[1]" class="hero-person-back" fade sizes="(min-width: 1024px) 15rem, 42vw" />
                        @endif
                        <x-person :asset="$people[0]" class="hero-person-front person-glow" fade priority sizes="(min-width: 1024px) 17rem, 50vw" />
                    </div>
                @endif
                <ul class="hero-chips" aria-hidden="true">
                    <li class="people-chip" style="--i: 0"><x-line-icon name="users" class="size-4" />{{ __('ui.people.chips.network') }}</li>
                    <li class="people-chip" style="--i: 1"><x-line-icon name="globe" class="size-4" />{{ __('ui.people.chips.bridge') }}</li>
                    <li class="people-chip" style="--i: 2"><x-line-icon name="chart" class="size-4" />{{ __('ui.people.chips.fields') }}</li>
                </ul>
            </div>
        </div>
    </div>
</section>
