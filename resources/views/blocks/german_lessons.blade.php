{{--
    German lessons (Phase 11 addition): the homepage section that replaced the
    German Lessons page (old addresses redirect to #german-lessons).

    - Left: label, heading, text, the button (register your interest) and a note.
    - Right: a team chat in German ("Show in English" adds the translation
      under each message). With a photo chosen: "people" (image_style) puts the
      people, background removed, behind the chat; "photo" shows the photo
      instead of the chat.
    - Below: up to four illustrated points, then phrase cards that flip to
      show what a phrase means (resources/js/app.js: initGermanLessons).

    The chat lines are interface text (lang/{locale}/pages.php german_lessons);
    everything else comes from the CMS block. Motion stops under reduced motion.
--}}
@php
    $headingId = 'section-'.$position;
    $asset = filled($data['image'] ?? null) ? \App\Models\MediaAsset::find($data['image']) : null;
    $hasImage = $asset?->image() !== null;
    $imageStyle = ($data['image_style'] ?? 'photo') === 'people' ? 'people' : 'photo';
    $buttonUrl = \App\Support\LinkTarget::url($data['button_target'] ?? null);
    $highlights = array_values(array_filter($data['highlights'] ?? [], fn ($item) => filled($item['title'] ?? null)));
    $phrases = array_values(array_filter($data['phrases'] ?? [], fn ($item) => filled($item['phrase'] ?? null)));
    $chat = trans('pages.german_lessons.chat');
@endphp

<section id="german-lessons" class="mx-auto max-w-7xl scroll-mt-28 px-4 py-14 sm:px-6 sm:py-20 lg:px-8" @if (filled($data['heading'] ?? null)) aria-labelledby="{{ $headingId }}" @endif>
    <div>
        <div class="grid items-center gap-10 lg:grid-cols-12 lg:gap-12">
            <div class="lg:col-span-5">
                @include('blocks.partials.heading', ['data' => \Illuminate\Support\Arr::except($data, 'intro'), 'number' => $number, 'id' => $headingId])

                <x-markdown :text="$data['body'] ?? null" class="mt-6 text-lg leading-relaxed text-muted" />

                @if ($buttonUrl && filled($data['button_label'] ?? null))
                    <div class="mt-8">
                        <x-button :href="$buttonUrl" size="lg">
                            {{ $data['button_label'] }}
                            <x-line-icon name="arrow-right" class="size-4" />
                        </x-button>
                    </div>
                @endif
                @if (filled($data['note'] ?? null))
                    <p class="mt-4 flex items-start gap-2 text-sm text-muted">
                        <x-line-icon name="calendar" class="mt-0.5 size-4 shrink-0 text-accent" />
                        {{ $data['note'] }}
                    </p>
                @endif
            </div>

            <div class="lg:col-span-7">
                @if ($hasImage && $imageStyle === 'photo')
                    <x-picture :asset="$asset" class="rounded-lg border border-line" sizes="(min-width: 1024px) 40rem, 100vw" />
                @else
                    @if ($hasImage)
                        <div class="lesson-stage">
                            <x-person :asset="$asset" class="lesson-people person-glow person-fade-x" sizes="(min-width: 1024px) 28rem, 88vw" />
                    @endif
                    {{-- A team chat in German, the everyday way talents use the language at work. --}}
                    <figure class="lesson-chat glass relative overflow-hidden p-0" data-lesson-chat aria-labelledby="lesson-chat-caption">
                        <div class="flex items-center justify-between gap-3 border-b border-line px-5 py-3">
                            <div class="flex items-center gap-3">
                                <span class="flex gap-1.5" aria-hidden="true">
                                    <span class="size-2.5 rounded-full bg-line"></span><span class="size-2.5 rounded-full bg-line"></span><span class="size-2.5 rounded-full bg-line"></span>
                                </span>
                                <span class="label-mono text-muted">{{ $chat['channel'] }}</span>
                            </div>
                            <button type="button" data-lesson-gloss aria-pressed="false"
                                class="inline-flex min-h-9 items-center gap-1.5 rounded-full border border-line px-3 text-xs font-semibold text-accent transition-colors duration-150 hover:border-accent focus-visible:outline-2 focus-visible:outline-accent">
                                <x-line-icon name="globe" class="size-4" />
                                <span data-gloss-show>{{ $chat['show_english'] }}</span>
                                <span data-gloss-hide hidden>{{ $chat['hide_english'] }}</span>
                            </button>
                        </div>

                        <ol class="space-y-4 px-5 py-6" role="list">
                            @foreach ($chat['messages'] as $index => $message)
                                @php($mine = $message['from'] === 'you')
                                <li class="lesson-msg flex items-end gap-3 {{ $mine ? 'flex-row-reverse' : '' }}" style="--i: {{ $index }}">
                                    <span class="flex size-9 shrink-0 items-center justify-center rounded-full text-xs font-bold {{ $mine ? 'bg-accent text-accent-contrast' : 'border border-line bg-surface text-fg' }}" aria-hidden="true">
                                        {{ $mine ? $chat['you_initials'] : $chat['colleague_initials'] }}
                                    </span>
                                    <div class="max-w-[80%] {{ $mine ? 'text-right' : '' }}">
                                        <p class="sr-only">{{ $mine ? $chat['you'] : $chat['colleague'] }}:</p>
                                        <p lang="de" class="inline-block rounded-2xl px-4 py-2.5 text-left text-base font-semibold {{ $mine ? 'rounded-br-md bg-accent text-accent-contrast' : 'rounded-bl-md border border-line bg-surface text-fg' }}">{{ $message['de'] }}</p>
                                        <p class="lesson-gloss mt-1 text-sm text-muted" hidden>{{ $message['gloss'] }}</p>
                                    </div>
                                </li>
                            @endforeach
                            <li class="lesson-msg flex items-center gap-3" style="--i: {{ count($chat['messages']) }}" aria-hidden="true">
                                <span class="flex size-9 shrink-0 items-center justify-center rounded-full border border-line bg-surface text-xs font-bold text-fg">{{ $chat['colleague_initials'] }}</span>
                                <span class="lesson-typing flex gap-1 rounded-2xl rounded-bl-md border border-line bg-surface px-4 py-3.5">
                                    <span class="size-2 rounded-full bg-muted"></span><span class="size-2 rounded-full bg-muted"></span><span class="size-2 rounded-full bg-muted"></span>
                                </span>
                            </li>
                        </ol>

                        <figcaption id="lesson-chat-caption" class="sr-only">{{ $chat['caption'] }}</figcaption>

                        {{-- Level badge, like a sticker on the window --}}
                        <div class="absolute right-4 bottom-4 hidden rotate-[-4deg] rounded-md border border-accent/50 bg-bg/80 px-3 py-2 shadow-lg sm:block" aria-hidden="true">
                            <p class="label-mono text-[0.625rem] text-muted">{{ $chat['level_label'] }}</p>
                            <p class="font-mono text-sm font-bold text-accent">A1 → A2 → B1 → B2</p>
                        </div>
                    </figure>
                    @if ($hasImage)
                        </div>
                    @endif
                @endif
            </div>
        </div>

        @if ($highlights !== [])
            @php($columns = [1 => '', 2 => 'md:grid-cols-2', 3 => 'md:grid-cols-3'][count($highlights)] ?? 'md:grid-cols-2 lg:grid-cols-4')
            <ul class="mt-14 grid gap-5 {{ $columns }}" role="list">
                @foreach ($highlights as $item)
                    @php($picture = in_array($item['illustration'] ?? null, \App\Support\Content\GermanLessonsSection::ILLUSTRATIONS, true) ? $item['illustration'] : 'talk')
                    <li class="glass flex flex-col p-6 transition-transform duration-300 ease-out hover:-translate-y-1 motion-reduce:transition-none motion-reduce:hover:translate-y-0">
                        <x-dynamic-component :component="'illustrations.'.$picture" class="h-28 w-full" />
                        <h3 class="mt-5 text-lg font-semibold text-fg">{{ $item['title'] }}</h3>
                        @if (filled($item['text'] ?? null))
                            <p class="mt-2 text-muted">{{ $item['text'] }}</p>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif

        @if ($phrases !== [])
            <div class="mt-14">
                <div class="flex flex-wrap items-baseline justify-between gap-x-6 gap-y-2">
                    @if (filled($data['phrases_heading'] ?? null))
                        <h3 class="text-xl font-semibold text-fg">{{ $data['phrases_heading'] }}</h3>
                    @endif
                    <p class="text-sm text-muted">{{ __('pages.german_lessons.flip_hint') }}</p>
                </div>
                <ul class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4" role="list">
                    @foreach ($phrases as $item)
                        <li>
                            <button type="button" class="phrase-card block w-full text-left" data-phrase-card aria-pressed="false">
                                <span class="phrase-card-inner">
                                    <span class="phrase-face glass flex min-h-36 flex-col justify-between p-5">
                                        <span lang="de" class="text-lg font-bold leading-snug text-fg">{{ $item['phrase'] }}</span>
                                        <span class="mt-4 inline-flex items-center gap-1.5 text-xs font-semibold text-accent" aria-hidden="true">
                                            <x-line-icon name="arrow-right" class="size-3.5" />
                                            {{ __('pages.german_lessons.flip') }}
                                        </span>
                                    </span>
                                    <span class="phrase-face phrase-face-back flex min-h-36 flex-col justify-center rounded-lg border border-accent/50 bg-accent/10 p-5">
                                        <span class="text-sm leading-relaxed text-fg">{{ $item['meaning'] ?? '' }}</span>
                                    </span>
                                </span>
                            </button>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>
</section>
