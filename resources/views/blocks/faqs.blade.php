{{--
    FAQ accordion with native <details> (no JavaScript). With a limit it is a
    teaser linking to the FAQs page; without one it lists every FAQ, and the
    page adds FAQPage structured data (App\Http\Controllers\PageController).
    Phase 11 addition: an open question gets an accent bar and opens smoothly
    (.faq in resources/css/pages.css); the FAQs page shows, beside the list,
    how many questions it answers and a link to ask another.
--}}
@php
    $headingId = 'section-'.$position;
    $limit = (int) ($data['limit'] ?? 0);
    $faqs = \App\Models\Faq::query()->forDisplay()->when($limit > 0, fn ($query) => $query->limit($limit))->get();
@endphp

@if ($faqs->isNotEmpty())
    <section class="mx-auto max-w-7xl px-4 py-14 sm:px-6 sm:py-20 lg:px-8" @if (filled($data['heading'] ?? null)) aria-labelledby="{{ $headingId }}" @endif>
        <div class="grid gap-10 lg:grid-cols-12 lg:gap-12">
            <div class="lg:col-span-4">
                @if (filled($data['label'] ?? null) || filled($data['heading'] ?? null) || $limit > 0)
                    @include('blocks.partials.heading', ['data' => $data, 'number' => $number, 'id' => $headingId])
                    @if ($limit > 0)
                        @include('blocks.partials.link', ['label' => $data['link_label'] ?? null, 'target' => 'faqs'])
                    @endif
                @else
                    {{-- Phase 11 addition: the full list without a heading (the FAQs page): how many questions, and where to ask another. --}}
                    <div class="faq-aside lg:sticky lg:top-32">
                        <p class="flex items-baseline gap-4">
                            <span class="faq-count">{{ $faqs->count() }}</span>
                            <span class="label-mono text-muted">{{ trans_choice('ui.faqs.count', $faqs->count()) }}</span>
                        </p>
                        <div class="mt-8 border-t border-line pt-6">
                            <p class="text-lg font-semibold text-fg">{{ __('ui.faqs.ask') }}</p>
                            <a href="{{ route('contact') }}" class="group mt-3 inline-flex min-h-11 items-center gap-2 text-sm font-semibold text-accent hover:underline">
                                {{ __('ui.faqs.ask_link') }}
                                <x-line-icon name="arrow-right" class="size-4 transition-transform duration-200 group-hover:translate-x-1" />
                            </a>
                        </div>
                    </div>
                @endif
            </div>

            <div class="lg:col-span-8">
                @foreach ($faqs as $faq)
                    <details class="faq group border-b border-line first:border-t">
                        <summary class="flex min-h-14 cursor-pointer items-center justify-between gap-6 py-5 text-left font-semibold text-fg">
                            <span>{{ $faq->question }}</span>
                            <x-line-icon name="chevron-down" class="size-5 text-muted transition-transform duration-200 group-open:rotate-180" />
                        </summary>
                        <div class="pb-6 leading-relaxed text-muted">{!! nl2br(e($faq->answer)) !!}</div>
                    </details>
                @endforeach
            </div>
        </div>
    </section>
@endif
