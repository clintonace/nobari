{{--
    Phase 1 placeholder body for a page: mono label, H1, lead line and a note
    that the content is coming. Every string comes from lang/{locale}/pages.php.

    <x-page-placeholder page="about" number="01" :label="__('ui.nav.about')" />
--}}
@props([
    'page',
    'label',
    'number' => null,
])

<section class="mx-auto max-w-7xl px-4 pt-16 pb-8 sm:px-6 sm:pt-24 lg:px-8" aria-labelledby="page-title">
    <div class="grid gap-10 lg:grid-cols-12 lg:gap-12">
        <div class="lg:col-span-7">
            <x-section-label :number="$number">{{ $label }}</x-section-label>
            <h1 id="page-title" class="mt-5 text-title font-bold text-fg sm:text-display">
                {{ __("pages.{$page}.heading") }}
            </h1>
            <p class="mt-6 max-w-2xl text-lg leading-relaxed text-muted">
                {{ __("pages.{$page}.lead") }}
            </p>
        </div>

        <div class="lg:col-span-5 lg:pt-12">
            <x-glass-card>
                <h2 class="text-lg font-semibold text-fg">{{ __('ui.placeholder.title') }}</h2>
                <p class="mt-2 text-muted">{{ __('ui.placeholder.body') }}</p>
            </x-glass-card>
        </div>
    </div>
</section>
