{{--
    Phones only: a Join button fixed to the bottom of the screen once the
    visitor has scrolled past the hero (resources/js/app.js shows it).
--}}
<div data-sticky-join hidden class="sticky-join fixed inset-x-0 bottom-0 z-40 px-4 pt-3 sm:hidden">
    <x-button :href="route('join')" size="lg" class="w-full shadow-lg" data-track="sticky-join">{{ __('ui.cta.join') }}</x-button>
</div>
