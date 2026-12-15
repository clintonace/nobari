{{-- Careers & Opportunities: the heading, then the filterable list of open roles (Livewire). --}}
<x-layouts.public page="careers" :livewire="true">
    <section class="mx-auto max-w-7xl px-4 pt-16 pb-20 sm:px-6 sm:pt-24 lg:px-8" aria-labelledby="page-title">
        <div class="max-w-3xl">
            <x-section-label number="05">{{ __('ui.nav.careers') }}</x-section-label>
            <h1 id="page-title" class="mt-5 text-title font-bold text-fg sm:text-display">{{ __('pages.careers.heading') }}</h1>
            <p class="mt-6 text-lg leading-relaxed text-muted">{{ __('pages.careers.lead') }}</p>
        </div>

        <div class="mt-12">
            <livewire:role-listing />
        </div>
    </section>
</x-layouts.public>
