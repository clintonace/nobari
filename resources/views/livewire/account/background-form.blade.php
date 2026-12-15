{{--
    "Education & experience" (Phase 11 addition, App\Livewire\Account\BackgroundForm):
    the qualifications and work experience, in two glass panels, saved together.

    With the CV scanner on and a CV saved, the copy panel (partials/cv-copy-panel)
    shows the candidate's CV beside the form (desktop) or as a bottom sheet
    ("View CV", mobile). Click a field, then a part of the CV, to fill it in.
    While the CV is being scanned the page checks back (wire:poll).
--}}
@php
    $shared = [
        'prefix' => 'account',
        'field' => 'dash-input mt-2',
        'label' => 'dash-label',
        'error' => 'dash-error',
        'optional' => '<span class="font-normal text-muted">('.e(__('talent.optional')).')</span>',
        'card' => 'rounded-xl border border-line p-4 sm:p-5',
    ];
    $split = $scan !== null;
@endphp

<div @if ($split) data-split @endif class="{{ $split ? 'lg:grid lg:grid-cols-[minmax(0,45fr)_minmax(0,55fr)] lg:items-start lg:gap-6' : '' }}">
    @if ($split)
        @include('livewire.partials.cv-copy-panel', ['scan' => $scan, 'contactChips' => false])
    @endif

    <div class="min-w-0 space-y-6">
        {{-- The CV beside the form: being prepared, or could not be. --}}
        @if ($cvState === 'pending')
            <p class="dash-glass flex items-center gap-3 p-4 text-sm text-fg" role="status" wire:poll.{{ (int) config('talent.scanner.saved.poll_seconds') }}s wire:key="account-scan-poll">
                <x-line-icon name="clock" class="size-5 shrink-0 text-accent" />
                {{ __('account.background.scan_pending') }}
            </p>
        @elseif ($cvState === 'failed')
            <div class="dash-glass flex flex-wrap items-center justify-between gap-3 p-4 text-sm text-fg" role="status">
                <p class="flex items-center gap-3">
                    <x-line-icon name="file-text" class="size-5 shrink-0 text-muted" />
                    {{ __('account.background.scan_failed') }}
                </p>
                @if ($canRescan)
                    <x-button variant="ghost" wire:click="rescan" wire:loading.attr="disabled">{{ __('talent.scanner.try_again') }}</x-button>
                @endif
            </div>
        @elseif ($cvState === 'ready')
            <p class="text-sm text-muted">{{ __('account.background.scan_ready') }}</p>
        @endif

        <form wire:submit="save" class="space-y-6" data-background-form novalidate>
            {{-- Mobile: opens the copy panel as a bottom sheet (it sits beside the form on desktop). --}}
            @if ($split)
                <button type="button" id="talent-view-cv" data-keep-target x-data x-on:click="$dispatch('talent-open-cv')" aria-controls="talent-cv-panel"
                    class="fixed right-4 bottom-4 z-30 inline-flex min-h-12 items-center gap-2 rounded-full bg-accent px-5 font-semibold text-accent-contrast shadow-lg focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent lg:hidden">
                    <x-line-icon name="file-text" class="size-5" />
                    {{ __('talent.scanner.view_cv') }}
                </button>
            @endif

            <section class="dash-glass p-6" aria-labelledby="background-educations">
                <h2 id="background-educations" class="text-base font-semibold text-fg">{{ __('talent.background.educations.title') }}</h2>
                <p class="mt-1 text-sm text-muted">{{ __('talent.background.educations.intro') }}</p>
                <div class="mt-6">
                    @include('livewire.partials.background-fields', ['kind' => 'educations'] + $shared)
                </div>
            </section>

            <section class="dash-glass p-6" aria-labelledby="background-experiences">
                <h2 id="background-experiences" class="text-base font-semibold text-fg">{{ __('talent.background.experiences.title') }}</h2>
                <p class="mt-1 text-sm text-muted">{{ __('talent.background.experiences.intro') }}</p>
                <div class="mt-6">
                    @include('livewire.partials.background-fields', ['kind' => 'experiences'] + $shared)
                </div>
            </section>

            <div class="flex flex-wrap items-center gap-4">
                <x-button type="submit" wire:loading.attr="disabled">{{ __('account.background.save') }}</x-button>
                <p class="text-sm text-fg" role="status" aria-live="polite">
                    @if ($saved)
                        <span class="inline-flex items-center gap-2"><x-line-icon name="check" class="size-5 text-accent" /> {{ __('account.background.saved') }}</span>
                    @endif
                </p>
            </div>
        </form>
    </div>

    {{-- "Copied" / "Filled in" messages; filled by the @script --}}
    <div wire:ignore class="contents">
        <div class="pointer-events-none fixed inset-x-0 bottom-20 z-[60] flex justify-center px-4 lg:bottom-6" role="status" aria-live="polite">
            <p data-toast class="hidden rounded-full bg-fg px-4 py-2 text-sm font-semibold text-bg shadow-lg"></p>
        </div>
    </div>
</div>

@script
<script>
    const root = $wire.$el;

    // After a failed save, focus the first field with an error.
    $wire.on('account-invalid', () => {
        requestAnimationFrame(() => root.querySelector('[aria-invalid="true"]')?.focus())
    });

    /*
     * Copy panel, as in the Talent Network form. Clicks are handled here for
     * the whole page, so they keep working when Livewire re-renders:
     * - [data-copy]: copies its text (Clipboard API, or a hidden textarea
     *   where that is not allowed, such as plain http);
     * - [data-block]: fills in the field selected last (a one-line field gets
     *   the line that was clicked), or copies the block when none is selected.
     */
    const messages = { copied: @js(__('talent.scanner.copied')), filled: @js(__('talent.scanner.filled', ['field' => ':field'])) };
    let target = null;
    let toastTimer;

    const toast = (message) => {
        const box = root.querySelector('[data-toast]');
        if (!box) return;
        box.textContent = message;
        box.classList.remove('hidden');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => box.classList.add('hidden'), 2200);
    };

    const copyText = async (text) => {
        try {
            await navigator.clipboard.writeText(text);
        } catch (error) {
            const area = document.createElement('textarea');
            area.value = text;
            area.setAttribute('readonly', '');
            area.style.position = 'fixed';
            area.style.top = '-1000px';
            document.body.appendChild(area);
            area.select();
            try { document.execCommand('copy'); } finally { area.remove(); }
        }
        toast(messages.copied);
    };

    const fillable = (el) => el instanceof HTMLElement && el.closest('[data-background-form]')
        && ((el.tagName === 'INPUT' && ['text', 'email', 'tel', 'url'].includes(el.type)) || el.tagName === 'TEXTAREA');

    const labelOf = (el) => {
        const label = el.id ? root.querySelector(`label[for="${el.id}"]`) : null;
        return (label?.textContent || el.getAttribute('aria-label') || '').replace(/\(.*?\)/g, '').trim();
    };

    const showTarget = () => {
        const hint = root.querySelector('[data-fill-target]');
        if (!hint) return;
        hint.textContent = target ? hint.dataset.template.replace(':field', labelOf(target)) : '';
        hint.classList.toggle('hidden', !target);
    };

    const lineAt = (block, event) => {
        const lines = block.dataset.text.split('\n');
        if (lines.filter((line) => line.trim()).length < 2) return block.dataset.text;
        const marked = event.target.closest('[data-line]');
        let index;
        if (marked && block.contains(marked)) {
            index = Number(marked.dataset.line);
        } else {
            const box = block.getBoundingClientRect();
            index = Math.floor(((event.clientY - box.top) / Math.max(box.height, 1)) * lines.length);
        }
        const line = lines[Math.min(lines.length - 1, Math.max(0, index))].trim();
        return line || block.dataset.text;
    };

    const fill = (el, text) => {
        const model = [...el.attributes].find((attribute) => attribute.name.startsWith('wire:model'))?.value;
        if (!model) return;
        let value = el.tagName === 'TEXTAREA'
            ? (el.value.trim() ? el.value.trimEnd() + '\n\n' + text : text)
            : text.replace(/\s*\n\s*/g, ' ').trim();
        const max = Number(el.getAttribute('maxlength')) || 0;
        if (max) value = value.slice(0, max);
        el.value = value;
        el.dispatchEvent(new Event('input', { bubbles: true }));
        $wire.$set(model, value);
        toast(messages.filled.replace(':field', labelOf(el)));
        window.dispatchEvent(new CustomEvent('talent-close-cv'));
        el.focus();
    };

    root.addEventListener('focusin', (event) => {
        if (event.target.closest('[data-copy-panel], [data-keep-target]')) return;
        target = fillable(event.target) ? event.target : null;
        showTarget();
    });

    root.addEventListener('click', (event) => {
        const button = event.target.closest('[data-copy]');
        if (button) {
            event.preventDefault();
            copyText(button.dataset.copy);
            return;
        }
        const block = event.target.closest('[data-block]');
        if (!block || window.getSelection()?.toString()) return;
        if (target?.isConnected) fill(target, target.tagName === 'TEXTAREA' ? block.dataset.text : lineAt(block, event));
        else copyText(block.dataset.text);
    });
</script>
@endscript
