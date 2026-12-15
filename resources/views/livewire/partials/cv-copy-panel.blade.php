{{--
    Copy panel (Phase 9): the scanned CV beside the Talent Network form.
    Included by livewire/talent-registration.blade.php with $scan (App\Support\Talent\CvScan).
    Phase 11 addition: also by the dashboard's "Education & experience"
    (livewire/account/background-form), and with 'contactChips' => false where there
    are no contact fields to fill in.

    - Desktop (lg): a sticky column left of the form (45%).
    - Mobile: a bottom sheet, opened by "View CV" (window event talent-open-cv).
    - Page view: the page images with a dashed box over every block. A box has
      a copy button; a section heading also has "Copy section".
    - Text view: the same blocks as text, by section, with copy buttons: the
      accessible way to copy.
    - Clicking a block fills in the form field selected last, or copies the
      block when no field is selected. A one-line field gets only the line
      that was clicked (text view: its [data-line]; page view: worked out
      from where the click fell in the box). The behaviour (copy, fill, toast) is in
      the view's @script, which handles [data-copy] and [data-block] clicks.
    - Chips: the email, phone number and LinkedIn profile found in the CV fill
      in their field in one click (TalentRegistration::useDetected).
--}}
@php
    $pages = $scan->pages();
    $sections = $scan->sections();
    $detected = $scan->detected();
    $total = count($pages);
    $hasText = $scan->blocks() !== [];
    $snippet = fn (string $text) => \Illuminate\Support\Str::limit((string) preg_replace('/\s+/u', ' ', $text), 48);
    $pad = 0.4; // % added around each block's box
    $box = fn (array $bbox) => sprintf(
        'left: %.3f%%; top: %.3f%%; width: %.3f%%; height: %.3f%%;',
        max(0, $bbox[0] * 100 - $pad),
        max(0, $bbox[1] * 100 - $pad),
        min(100, ($bbox[2] - $bbox[0]) * 100 + 2 * $pad),
        min(100, ($bbox[3] - $bbox[1]) * 100 + 2 * $pad),
    );
    $chips = ['email' => 'mail', 'phone' => 'phone', 'linkedin' => 'linkedin'];
    $copyButton = 'inline-flex size-8 shrink-0 items-center justify-center rounded-md border border-line bg-surface text-accent shadow-sm transition-colors duration-150 hover:border-accent hover:bg-accent hover:text-accent-contrast focus-visible:outline-2 focus-visible:outline-accent';
    $sectionButton = 'inline-flex min-h-8 shrink-0 items-center gap-1.5 rounded-md border border-line bg-surface px-2.5 text-xs font-semibold text-accent shadow-sm transition-colors duration-150 hover:border-accent hover:bg-accent hover:text-accent-contrast focus-visible:outline-2 focus-visible:outline-accent';
@endphp

<div x-data="{ open: false, view: 'page' }" class="contents" wire:key="talent-cv-panel">
    {{-- Mobile: dims the form behind the sheet --}}
    <div x-show="open" x-on:click="open = false" class="fixed inset-0 z-40 bg-black/50 lg:hidden" aria-hidden="true" style="display: none"></div>

    <aside id="talent-cv-panel" data-copy-panel aria-labelledby="talent-cv-panel-title"
        x-on:talent-open-cv.window="open = true; $nextTick(() => $refs.title.focus())"
        x-on:talent-close-cv.window="open = false"
        x-on:keydown.escape="if (open) { open = false; document.getElementById('talent-view-cv')?.focus() }"
        x-bind:role="open ? 'dialog' : null" x-bind:aria-modal="open ? 'true' : null"
        x-bind:class="open ? '' : 'max-lg:hidden'"
        class="flex flex-col overflow-hidden rounded-lg border border-line bg-surface shadow-lg
            max-lg:fixed max-lg:inset-x-0 max-lg:bottom-0 max-lg:z-50 max-lg:h-[85dvh] max-lg:rounded-b-none
            lg:sticky lg:top-24 lg:max-h-[calc(100dvh-7rem)]">

        <header class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-4 py-3">
            <h2 id="talent-cv-panel-title" x-ref="title" tabindex="-1" class="flex items-center gap-2 font-semibold text-fg focus:outline-none">
                <x-line-icon name="file-text" class="size-5 text-accent" />
                {{ __('talent.scanner.panel_title') }}
            </h2>
            <div class="flex items-center gap-2">
                <div class="inline-flex rounded-md border border-line p-0.5" role="group" aria-label="{{ __('talent.scanner.views') }}">
                    <button type="button" x-on:click="view = 'page'" x-bind:aria-pressed="view === 'page'" aria-pressed="true"
                        x-bind:class="view === 'page' ? 'bg-accent text-accent-contrast' : 'text-muted hover:text-fg'"
                        class="inline-flex min-h-9 items-center gap-1.5 rounded px-2.5 text-xs font-semibold focus-visible:outline-2 focus-visible:outline-accent">
                        <x-line-icon name="image" class="size-4" />
                        {{ __('talent.scanner.page_view') }}
                    </button>
                    <button type="button" x-on:click="view = 'text'" x-bind:aria-pressed="view === 'text'" aria-pressed="false"
                        x-bind:class="view === 'text' ? 'bg-accent text-accent-contrast' : 'text-muted hover:text-fg'"
                        class="inline-flex min-h-9 items-center gap-1.5 rounded px-2.5 text-xs font-semibold focus-visible:outline-2 focus-visible:outline-accent">
                        <x-line-icon name="list" class="size-4" />
                        {{ __('talent.scanner.text_view') }}
                    </button>
                </div>
                <button type="button" x-on:click="open = false; document.getElementById('talent-view-cv')?.focus()"
                    class="inline-flex size-9 items-center justify-center rounded-md text-muted hover:bg-fg/10 hover:text-fg focus-visible:outline-2 focus-visible:outline-accent lg:hidden"
                    aria-label="{{ __('talent.scanner.close') }}">
                    <x-line-icon name="x" class="size-5" />
                </button>
            </div>
        </header>

        <div class="flex-1 space-y-4 overflow-y-auto overscroll-contain p-4">
            <p class="text-sm text-muted">{{ __('talent.scanner.hint') }}</p>
            {{-- Set by the @script when a field is selected; kept across renders --}}
            <div wire:ignore>
                <p data-fill-target data-template="{{ __('talent.scanner.target', ['field' => ':field']) }}" aria-live="polite"
                    class="hidden rounded-md border border-accent/40 bg-accent/10 px-3 py-2 text-sm font-semibold text-fg"></p>
            </div>

            @if ($scan->method() === 'ocr')
                <p class="rounded-md border border-amber-500/50 bg-amber-500/10 px-3 py-2 text-sm text-fg">{{ __('talent.scanner.ocr_note') }}</p>
            @endif

            @if (($contactChips ?? true) && array_filter($detected))
                <div>
                    <p class="text-xs font-semibold text-muted">{{ __('talent.scanner.detected') }}</p>
                    <ul class="mt-2 flex flex-wrap gap-2" role="list">
                        @foreach ($chips as $kind => $icon)
                            @if ($detected[$kind])
                                <li wire:key="cv-chip-{{ $kind }}">
                                    <button type="button" wire:click="useDetected('{{ $kind }}')" data-chip="{{ $kind }}"
                                        aria-label="{{ __("talent.scanner.use.{$kind}", ['value' => $detected[$kind]]) }}"
                                        class="inline-flex min-h-9 max-w-full items-center gap-2 rounded-full border border-accent/40 bg-accent/10 px-3 text-sm text-fg transition-colors duration-150 hover:border-accent hover:bg-accent/20 focus-visible:outline-2 focus-visible:outline-accent">
                                        <x-line-icon :name="$icon" class="size-4 text-accent" />
                                        <span class="truncate">{{ $kind === 'linkedin' ? preg_replace('#^https://www\.#', '', $detected[$kind]) : $detected[$kind] }}</span>
                                        <x-line-icon name="plus" class="size-4 text-accent" />
                                    </button>
                                </li>
                            @endif
                        @endforeach
                    </ul>
                </div>
            @endif

            @unless ($hasText)
                <p class="text-sm text-fg">{{ __('talent.scanner.empty') }}</p>
            @endunless

            {{-- Page view: the CV pages with a box over every block --}}
            <div x-show="view === 'page'" class="space-y-4">
                @foreach ($pages as $page)
                    <figure class="relative" wire:key="cv-page-{{ $page['number'] }}">
                        <img src="{{ $page['url'] }}" width="{{ (int) round($page['width'] * 1.5) }}" height="{{ (int) round($page['height'] * 1.5) }}"
                            alt="{{ __('talent.scanner.page_alt', ['number' => $page['number'], 'total' => $total]) }}"
                            loading="{{ $page['number'] === 1 ? 'eager' : 'lazy' }}" decoding="async" draggable="false"
                            class="block h-auto w-full select-none rounded-md border border-line bg-white">
                        @foreach ($page['blocks'] as $block)
                            <div data-block data-kind="{{ $block['kind'] }}" data-text="{{ $block['text'] }}" wire:key="cv-box-{{ $block['id'] }}"
                                class="group absolute cursor-pointer rounded-sm border border-dashed border-accent/70 transition-colors duration-150 hover:border-solid hover:border-accent hover:bg-accent/15"
                                style="{{ $box($block['bbox']) }}">
                                {{-- On touch screens a tap on the box copies or fills it in, so the
                                     buttons stay hidden there; the text view has them for everyone. --}}
                                <span class="absolute -top-4 {{ $block['bbox'][0] < 0.35 ? 'left-0' : 'right-0' }} z-10 flex gap-1 opacity-0 transition-opacity duration-150 group-hover:opacity-100 group-focus-within:opacity-100 [@media(hover:none)]:hidden">
                                    @if ($block['starts_section'] && $block['section_text'] !== '')
                                        <button type="button" data-copy="{{ $block['section_text'] }}" class="{{ $sectionButton }}"
                                            aria-label="{{ __('talent.scanner.copy_section_label', ['section' => $block['section']]) }}">
                                            <x-line-icon name="copy" class="size-3.5" />
                                            {{ __('talent.scanner.copy_section') }}
                                        </button>
                                    @endif
                                    <button type="button" data-copy="{{ $block['text'] }}" class="{{ $copyButton }}"
                                        aria-label="{{ __('talent.scanner.copy_label', ['text' => $snippet($block['text'])]) }}">
                                        <x-line-icon name="copy" class="size-4" />
                                    </button>
                                </span>
                            </div>
                        @endforeach
                    </figure>
                @endforeach
            </div>

            {{-- Text view: the same blocks as text, section by section --}}
            <div x-show="view === 'text'" class="space-y-6" style="display: none">
                @foreach ($sections as $index => $section)
                    <section aria-labelledby="cv-section-{{ $index }}" wire:key="cv-section-{{ $index }}">
                        <div class="flex items-center justify-between gap-3">
                            <h3 id="cv-section-{{ $index }}" class="label-mono text-accent">{{ $section['name'] ?? __('talent.scanner.no_section') }}</h3>
                            @if ($section['name'] !== null && $section['text'] !== '')
                                <button type="button" data-copy="{{ $section['text'] }}" class="{{ $sectionButton }}"
                                    aria-label="{{ __('talent.scanner.copy_section_label', ['section' => $section['name']]) }}">
                                    <x-line-icon name="copy" class="size-3.5" />
                                    {{ __('talent.scanner.copy_section') }}
                                </button>
                            @endif
                        </div>
                        <ul class="mt-2 space-y-2" role="list">
                            @foreach ($section['blocks'] as $block)
                                <li data-block data-kind="{{ $block['kind'] }}" data-text="{{ $block['text'] }}" wire:key="cv-text-{{ $block['id'] }}"
                                    class="flex cursor-pointer items-start gap-3 rounded-md border border-dashed border-line p-3 transition-colors duration-150 hover:border-accent hover:bg-accent/5">
                                    <p class="min-w-0 flex-1 break-words text-sm text-fg {{ $block['kind'] === 'heading' ? 'font-semibold' : '' }}">
                                        @foreach (explode("\n", $block['text']) as $number => $line)
                                            <span data-line="{{ $number }}" class="block min-h-[1lh]">{{ $line }}</span>
                                        @endforeach
                                    </p>
                                    <button type="button" data-copy="{{ $block['text'] }}" class="{{ $copyButton }}"
                                        aria-label="{{ __('talent.scanner.copy_label', ['text' => $snippet($block['text'])]) }}">
                                        <x-line-icon name="copy" class="size-4" />
                                    </button>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endforeach
            </div>
        </div>
    </aside>
</div>
