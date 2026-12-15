{{--
    Section heading shared by blocks: mono label "What we do", an H2 and an optional intro.
    @include('blocks.partials.heading', ['data' => $data, 'number' => $number, 'id' => $headingId])
--}}
@if (filled($data['label'] ?? null))
    <x-section-label :number="$number">{{ $data['label'] }}</x-section-label>
@endif
@if (filled($data['heading'] ?? null))
    <h2 id="{{ $id }}" class="mt-4 text-title font-bold text-fg">{{ $data['heading'] }}</h2>
@endif
@if (filled($data['intro'] ?? null))
    <p class="mt-5 max-w-2xl text-lg leading-relaxed text-muted">{{ $data['intro'] }}</p>
@endif
