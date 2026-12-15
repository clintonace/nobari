{{--
    Join the Talent Network (Phase 5): the 3-step form (App\Livewire\TalentRegistration).
    Apply Now on a role links here with ?role={slug}, which pre-selects that role.
    Never page-cached: the form is a Livewire component with a CSRF token.
    With the CV copy panel open (Phase 9, [data-split] on the form) the intro
    column steps aside on large screens, so the CV and the form share the width.
--}}
<x-layouts.public page="join" :livewire="true">
    <section class="mx-auto max-w-7xl px-4 pt-12 pb-20 sm:px-6 sm:pt-20 lg:px-8" aria-labelledby="page-title">
        <div class="group/join grid gap-10 lg:grid-cols-12 lg:gap-12">
            <div class="lg:col-span-4 lg:group-has-[[data-split]]/join:hidden">
                <x-section-label number="06">{{ __('ui.nav.join') }}</x-section-label>
                <h1 id="page-title" class="mt-5 text-title font-bold text-fg">{{ __('pages.join.heading') }}</h1>
                <p class="mt-5 text-lg leading-relaxed text-muted">{{ __('pages.join.lead') }}</p>

                <h2 class="mt-10 text-sm font-semibold text-fg">{{ __('talent.next.heading') }}</h2>
                <ol class="mt-4 space-y-4" role="list">
                    @foreach (['confirm', 'review', 'contact'] as $index => $item)
                        <li class="flex gap-4">
                            <span class="label-mono pt-0.5 text-accent">0{{ $index + 1 }}</span>
                            <span class="text-sm leading-relaxed text-muted">{{ __("talent.next.{$item}") }}</span>
                        </li>
                    @endforeach
                </ol>
            </div>

            <div class="lg:col-span-8 lg:group-has-[[data-split]]/join:col-span-12">
                <livewire:talent-registration />
            </div>
        </div>
    </section>
</x-layouts.public>
