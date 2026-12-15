{{--
    A CMS page (App\Models\Page): renders its blocks in order.
    Each block type has a view in resources/views/blocks/.
--}}
@php
    /** @var \App\Models\Page $page */
    $blocks = $page->blocks();

    // Homepage sections 01–03 stack as sticky cards while scrolling (see .stack-cards in app.css).
    $stack = $page->key === 'home' ? array_slice(array_keys($blocks), 1, 3) : [];
    if (count($stack) < 2) {
        $stack = [];
    }
    $stackFirst = $stack[0] ?? null;
    $stackLast = $stack === [] ? null : $stack[array_key_last($stack)];
@endphp

<x-layouts.public
    :page="$page->key"
    :title="$page->meta_title ?: $page->title"
    :description="$page->meta_description ?: ''"
    :image="$page->shareImage?->shareImageUrl()"
    :schema="$schema"
    :noindex="$preview"
>
    @if ($preview)
        <div class="mx-auto max-w-7xl px-4 pt-4 sm:px-6 lg:px-8">
            <p class="flex flex-wrap items-center gap-x-4 gap-y-2 rounded-md border border-amber-500/50 bg-amber-500/10 px-4 py-3 text-sm text-fg" role="status">
                <span class="label-mono">{{ __('ui.preview.label') }}</span>
                <span>{{ __('ui.preview.text') }}</span>
                <a href="{{ \App\Filament\Resources\Pages\PageResource::getUrl('edit', ['record' => $page], panel: 'admin') }}" class="font-semibold text-accent hover:underline">{{ __('ui.preview.edit') }}</a>
            </p>
        </div>
    @endif

    {{--
        Each block is rendered first, so a block with nothing to show (an FAQ teaser
        with no FAQs) leaves no divider behind. A divider goes before every shown
        block but the first; the stacked cards are already separate panels, so
        only the stack as a whole gets one.
        Phase 11 change: dividers on the homepage only, at the client's request;
        the other pages' sections are set apart by their own spacing.
    --}}
    @php
        $shown = 0;
        $dividers = $page->key === 'home';
    @endphp
    @foreach ($blocks as $position => $block)
        @php
            $html = view()->exists('blocks.'.$block['type'])
                ? trim(view('blocks.'.$block['type'], [
                    'data' => $block['data'] ?? [],
                    'page' => $page,
                    'position' => $position,
                    'number' => $position > 0 ? sprintf('%02d', $position) : null,
                    'stackIndex' => in_array($position, $stack, true) ? array_search($position, $stack, true) : null,
                ])->render())
                : '';
            $inStack = in_array($position, $stack, true) && $position !== $stackFirst;
        @endphp

        @if ($dividers && $html !== '' && $shown > 0 && ! $inStack)
            <x-section-divider />
        @endif

        @if ($position === $stackFirst)
            <div class="stack-cards" data-stack-cards>
        @endif

        {!! $html !!}

        @if ($position === $stackLast)
            </div>
        @endif

        @php
            $shown += $html !== '' ? 1 : 0;
        @endphp
    @endforeach

    @if ($page->key === 'home')
        @include('partials.sticky-join')
    @endif
</x-layouts.public>
