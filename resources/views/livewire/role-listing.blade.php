{{--
    Careers listing (App\Livewire\RoleListing). A glass filter bar above solid role cards.
    The form is a real GET form, so filters also work without JavaScript.
--}}
@php
    $fieldClasses = 'mt-2 block min-h-11 w-full rounded-md border border-line bg-surface px-3 py-2.5 text-sm text-fg placeholder:text-muted/70 '
        .'focus:border-accent focus:outline-2 focus:outline-offset-0 focus:outline-accent';
    $roles = $this->roles;
    $careersUrl = url($locale.'/'.trans('routes.careers', [], $locale));
    $joinUrl = url($locale.'/'.trans('routes.join', [], $locale));
@endphp

<div>
    <form method="GET" action="{{ $careersUrl }}" wire:submit="$refresh" class="glass p-4 sm:p-6" role="search" aria-label="{{ __('careers.listing.filters') }}">
        <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-12 lg:items-end">
            <div class="md:col-span-2 lg:col-span-4">
                <label for="roles-q" class="text-sm font-semibold text-fg">{{ __('careers.listing.search') }}</label>
                <div class="relative">
                    <x-line-icon name="search" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted" />
                    <input type="search" id="roles-q" name="q" value="{{ $q }}" maxlength="100"
                        wire:model.live.debounce.350ms="q"
                        placeholder="{{ __('careers.listing.search_placeholder') }}"
                        class="{{ $fieldClasses }} pl-9" autocomplete="off">
                </div>
            </div>

            @foreach ([
                ['workstream', $workstreams, 'any_workstream', 'lg:col-span-2'],
                ['arrangement', $arrangements, 'any_arrangement', 'lg:col-span-2'],
                ['location', $this->locations, 'any_location', 'lg:col-span-2'],
                ['type', $types, 'any_type', 'lg:col-span-2'],
            ] as [$name, $options, $anyKey, $span])
                <div class="{{ $span }}">
                    <label for="roles-{{ $name }}" class="text-sm font-semibold text-fg">{{ __("careers.listing.{$name}") }}</label>
                    <select id="roles-{{ $name }}" name="{{ $name }}" wire:model.live="{{ $name }}" class="{{ $fieldClasses }}">
                        <option value="">{{ __("careers.listing.{$anyKey}") }}</option>
                        @foreach ($options as $value => $label)
                            <option value="{{ $value }}" @selected($$name === (string) $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            @endforeach
        </div>

        <div class="mt-4 flex flex-wrap items-center gap-x-6 gap-y-3">
            <p class="text-sm font-semibold text-fg" aria-live="polite" aria-atomic="true">
                {{ trans_choice('careers.listing.results', $roles->count(), ['count' => $roles->count()]) }}
            </p>

            @if ($this->hasFilters())
                <a href="{{ $careersUrl }}" wire:click.prevent="clearFilters" class="inline-flex items-center gap-1.5 text-sm font-semibold text-accent hover:underline">
                    <x-line-icon name="x" class="size-4" />
                    {{ __('careers.listing.clear') }}
                </a>
            @endif

            {{-- Only needed without JavaScript: with it, results update as you type and choose. --}}
            <noscript>
                <x-button type="submit" variant="ghost">{{ __('careers.listing.apply_filters') }}</x-button>
            </noscript>
        </div>
    </form>

    <div class="mt-8 transition-opacity duration-200" wire:loading.class="opacity-60" wire:target="q,workstream,arrangement,location,type,clearFilters">
        @if ($roles->isNotEmpty())
            <ul class="grid gap-4 md:grid-cols-2 lg:grid-cols-3" role="list" aria-label="{{ __('careers.listing.label') }}">
                @foreach ($roles as $role)
                    <li wire:key="role-{{ $role->id }}">
                        <x-role-card :role="$role" heading="h2" />
                    </li>
                @endforeach
            </ul>
        @else
            <div class="rounded-lg border border-dashed border-line p-8 sm:p-12">
                <h2 class="text-xl font-semibold text-fg">
                    {{ $this->anyOpen ? __('careers.listing.no_match_heading') : __('careers.listing.none_heading') }}
                </h2>
                <p class="mt-3 max-w-2xl leading-relaxed text-muted">
                    {{ $this->anyOpen ? __('careers.listing.no_match_text') : __('careers.listing.none_text') }}
                </p>
                <div class="mt-6 flex flex-wrap gap-3">
                    <x-button :href="$joinUrl">{{ __('careers.listing.join') }}</x-button>
                    @if ($this->hasFilters())
                        <x-button :href="$careersUrl" variant="ghost" wire:click.prevent="clearFilters">{{ __('careers.listing.clear') }}</x-button>
                    @endif
                </div>
            </div>
        @endif
    </div>
</div>
