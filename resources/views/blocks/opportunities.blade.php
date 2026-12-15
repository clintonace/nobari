{{--
    Featured opportunities. With no live roles the list is hidden and a
    "Join the Talent Network" prompt takes its place, so the page never shows an empty list.
--}}
@php
    $headingId = 'section-'.$position;
    $roles = app(\App\Support\Opportunities::class)->featured((int) ($data['limit'] ?? 3));
@endphp

<section class="mx-auto max-w-7xl px-4 py-14 sm:px-6 sm:py-20 lg:px-8" aria-labelledby="{{ $headingId }}">
    @if ($roles->isNotEmpty())
        <div>
            @include('blocks.partials.heading', ['data' => $data, 'number' => $number, 'id' => $headingId])

            <ul class="mt-10 grid gap-4 md:grid-cols-3" role="list">
                @foreach ($roles as $role)
                    <li>
                        <x-role-card :role="$role" heading="h3" />
                    </li>
                @endforeach
            </ul>

            @include('blocks.partials.link', ['label' => $data['link_label'] ?? null, 'target' => 'careers'])
        </div>
    @else
        <div class="glass grid gap-6 p-6 sm:p-10 lg:grid-cols-12 lg:items-center">
            <div class="lg:col-span-8">
                @if (filled($data['label'] ?? null))
                    <x-section-label :number="$number">{{ $data['label'] }}</x-section-label>
                @endif
                <h2 id="{{ $headingId }}" class="mt-4 text-2xl font-bold text-fg sm:text-3xl">{{ $data['empty_heading'] ?? '' }}</h2>
                @if (filled($data['empty_text'] ?? null))
                    <p class="mt-3 max-w-2xl leading-relaxed text-muted">{{ $data['empty_text'] }}</p>
                @endif
            </div>
            @if (filled($data['empty_button_label'] ?? null))
                <div class="lg:col-span-4 lg:text-right">
                    <x-button :href="route('join')" size="lg">{{ $data['empty_button_label'] }}</x-button>
                </div>
            @endif
        </div>
    @endif
</section>
