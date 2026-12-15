{{-- How to Join: numbered stepper, vertical on phones and horizontal on large screens. --}}
@php
    $headingId = 'section-'.$position;
    $steps = array_values(array_filter($data['items'] ?? [], fn ($item) => filled($item['title'] ?? null)));
@endphp

<section class="mx-auto max-w-7xl px-4 py-14 sm:px-6 sm:py-20 lg:px-8" @if (filled($data['heading'] ?? null)) aria-labelledby="{{ $headingId }}" @endif>
    <div>
        <div class="max-w-3xl">
            @include('blocks.partials.heading', ['data' => $data, 'number' => $number, 'id' => $headingId])
        </div>

        <ol class="stepper mt-12" style="--steps: {{ max(1, min(count($steps), 6)) }}" role="list">
            @foreach ($steps as $i => $step)
                <li class="stepper-step">
                    <span class="stepper-number label-mono" aria-hidden="true">{{ sprintf('%02d', $i + 1) }}</span>
                    <h3 class="font-semibold text-fg">{{ $step['title'] }}</h3>
                    @if (filled($step['text'] ?? null))
                        <p class="mt-2 text-sm leading-relaxed text-muted">{{ $step['text'] }}</p>
                    @endif
                </li>
            @endforeach
        </ol>

        @if (filled($data['note'] ?? null))
            <p class="mt-10 max-w-3xl text-sm text-muted">{{ $data['note'] }}</p>
        @endif
    </div>
</section>
