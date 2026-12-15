{{--
    Phase 11 addition: a heading whose words rise into view one after another
    once their [data-reveal] container scrolls in (initReveal in app.js,
    .reveal-word in resources/css/closing.css).

    <h2 data-reveal><x-reveal-words :text="$heading" /></h2>

    Each word sits in a clipping box, so it slides up from behind an invisible
    line. Without JavaScript, or under reduced motion, the words simply show.
    `start` offsets the stagger when other items in the same container come first.
--}}
@props(['text' => '', 'start' => 0])

@foreach (preg_split('/\s+/u', trim((string) $text), -1, PREG_SPLIT_NO_EMPTY) as $index => $word)<span class="reveal-word"><span style="--i: {{ $start + $index }}">{{ $word }}</span></span>
@endforeach
