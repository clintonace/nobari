{{--
    A role page (App\Http\Controllers\JobRoleController).
    Open: details, Apply now (Phase 11: and Quick apply for candidates with an account) and share links. Closed: a "closed" message instead of Apply,
    the details kept for reference, and noindex. Draft previews show a banner for staff.
--}}
@php
    $locale = app()->getLocale();
    $title = (string) $role->translated('title');
    $summary = (string) $role->translated('summary');
    $responsibilities = $role->responsibilityList();
    $required = $role->skillList('required_skills');
    $preferred = $role->skillList('preferred_skills');
    $careersUrl = url($locale.'/'.trans('routes.careers', [], $locale));
    $joinUrl = url($locale.'/'.trans('routes.join', [], $locale));
    $applyUrl = $joinUrl.'?'.http_build_query(['role' => $role->slug]);
    $deadline = $role->deadline?->locale($locale)->translatedFormat(__('careers.date_format'));

    $details = array_filter([
        'workstream' => ['layers', $role->workstream->label()],
        'arrangement' => ['globe', $role->work_arrangement->label()],
        'location' => ['map-pin', $role->location()],
        'type' => ['briefcase', $role->engagement_type->label()],
        'salary' => $role->salaryText() ? ['wallet', $role->salaryText()] : null,
        // A closed role no longer has a date to apply by.
        'deadline' => $deadline && ! $closed ? ['calendar', $deadline] : null,
    ]);

    $metaTitle = $closed ? __('careers.role.closed_meta', ['title' => $title]) : $title;
    $description = \Illuminate\Support\Str::limit(preg_replace('/\s+/', ' ', $summary), 150);
@endphp

<x-layouts.public
    page="careers"
    :title="\Illuminate\Support\Str::limit($metaTitle, 60 - mb_strlen(' | '.config('app.name')), '…')"
    :description="$description"
    :image="$role->shareImageUrl()"
    :schema="$schema"
    :noindex="$closed || $preview"
>
    @if ($preview)
        <div class="mx-auto max-w-7xl px-4 pt-4 sm:px-6 lg:px-8">
            <p class="flex flex-wrap items-center gap-x-4 gap-y-2 rounded-md border border-amber-500/50 bg-amber-500/10 px-4 py-3 text-sm text-fg" role="status">
                <span class="label-mono">{{ __('ui.preview.label') }}</span>
                <span>{{ __('careers.role.preview') }}</span>
                <a href="{{ \App\Filament\Resources\JobRoles\JobRoleResource::getUrl('edit', ['record' => $role], panel: 'admin') }}" class="font-semibold text-accent hover:underline">{{ __('careers.role.preview_edit') }}</a>
            </p>
        </div>
    @endif

    <article class="mx-auto max-w-7xl px-4 pt-10 pb-20 sm:px-6 sm:pt-14 lg:px-8" aria-labelledby="page-title">
        <nav aria-label="{{ __('careers.role.breadcrumb') }}">
            <ol class="flex flex-wrap items-center gap-2 text-sm text-muted" role="list">
                <li><a href="{{ url($locale) }}" class="hover:text-fg hover:underline">{{ __('ui.nav.home') }}</a></li>
                <li aria-hidden="true">/</li>
                <li><a href="{{ $careersUrl }}" class="hover:text-fg hover:underline">{{ __('ui.nav.careers') }}</a></li>
                <li aria-hidden="true">/</li>
                <li><span aria-current="page" class="text-fg">{{ $title }}</span></li>
            </ol>
        </nav>

        <header class="mt-8 max-w-4xl">
            <div class="flex flex-wrap items-center gap-3">
                <p class="label-mono text-accent">{{ $role->workstream->label() }}</p>
                @if ($closed)
                    <span class="label-mono rounded-full border border-line px-2.5 py-1 text-muted">{{ __('careers.role.closed_label') }}</span>
                @endif
            </div>
            <h1 id="page-title" class="mt-4 text-title font-bold text-fg sm:text-display">{{ $title }}</h1>
            <p class="mt-5 text-lg text-muted">
                {{ collect([$role->work_arrangement->label(), $role->location(), $role->engagement_type->label()])->filter()->implode(' · ') }}
            </p>
        </header>

        @if ($closed)
            <div class="mt-10 max-w-4xl rounded-lg border border-amber-500/50 bg-amber-500/10 p-6 sm:p-8" role="status">
                <h2 class="text-xl font-semibold text-fg">{{ __('careers.role.closed_heading') }}</h2>
                <p class="mt-3 leading-relaxed text-fg/80">{{ __('careers.role.closed_text') }}</p>
                <div class="mt-6 flex flex-wrap gap-3">
                    <x-button :href="$careersUrl">{{ __('careers.role.see_open_roles') }}</x-button>
                    <x-button :href="$joinUrl" variant="ghost">{{ __('careers.listing.join') }}</x-button>
                </div>
            </div>
        @endif

        <div class="mt-12 grid gap-12 lg:grid-cols-12">
            <div class="cms-text space-y-10 lg:col-span-7">
                @if (filled($summary))
                    <section aria-labelledby="role-about">
                        <h2 id="role-about" class="text-xl font-semibold text-fg">{{ __('careers.role.about') }}</h2>
                        <div class="mt-4 space-y-4 leading-relaxed text-muted">
                            @foreach (preg_split('/\R{2,}/', trim($summary)) as $paragraph)
                                <p>{{ trim($paragraph) }}</p>
                            @endforeach
                        </div>
                    </section>
                @endif

                @foreach ([
                    'responsibilities' => $responsibilities,
                    'required_skills' => $required,
                    'preferred_skills' => $preferred,
                ] as $key => $items)
                    @if ($items !== [])
                        <section aria-labelledby="role-{{ $key }}">
                            <h2 id="role-{{ $key }}" class="text-xl font-semibold text-fg">{{ __("careers.role.{$key}") }}</h2>
                            <ul class="mt-4 space-y-3" role="list">
                                @foreach ($items as $item)
                                    <li class="flex gap-3 leading-relaxed text-muted">
                                        <x-line-icon name="check" class="mt-0.5 size-5 text-accent" />
                                        <span>{{ $item }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </section>
                    @endif
                @endforeach
            </div>

            <aside class="lg:col-span-5" aria-label="{{ __('careers.role.details') }}">
                <div class="glass p-6 sm:p-8 lg:sticky lg:top-28">
                    <h2 class="text-lg font-semibold text-fg">{{ __('careers.role.details') }}</h2>
                    <dl class="mt-5 space-y-4">
                        {{-- Only dt/dd inside each group (valid <dl>): the icon sits in the dt. --}}
                        @foreach ($details as $key => [$icon, $value])
                            <div>
                                <dt class="flex items-center gap-3 text-xs font-semibold tracking-wide text-muted uppercase">
                                    <x-line-icon :name="$icon" class="size-5 text-accent" />
                                    {{ __("careers.role.{$key}") }}
                                </dt>
                                <dd class="mt-0.5 pl-8 text-fg">{{ $value }}</dd>
                            </div>
                        @endforeach
                    </dl>

                    @unless ($closed)
                        <div class="mt-8 border-t border-line pt-6">
                            <x-button :href="$applyUrl" size="lg" class="w-full" data-track="apply">{{ __('careers.role.apply') }}</x-button>
                            <p class="mt-3 text-sm text-muted">{{ __('careers.role.apply_note') }}</p>
                            {{-- Phase 11: candidates with an account apply with their saved profile (login first if needed). --}}
                            <x-button :href="\App\Support\Account\AccountUrls::to('account_apply', ['slug' => $role->slug], $locale)" variant="ghost" class="mt-4 w-full">{{ __('account.apply.quick') }}</x-button>
                            <p class="mt-2 text-sm text-muted">{{ __('account.apply.quick_note') }}</p>
                        </div>

                        <div class="mt-8 border-t border-line pt-6">
                            <h2 class="text-sm font-semibold text-fg">{{ __('careers.role.share') }}</h2>
                            <x-share-links class="mt-3" :url="$role->publicUrl($locale)" :text="__('careers.role.share_text', ['title' => $title])" />
                        </div>
                    @endunless
                </div>
            </aside>
        </div>

        <p class="mt-16">
            <a href="{{ $careersUrl }}" class="inline-flex items-center gap-2 font-semibold text-accent hover:underline">
                <x-line-icon name="arrow-left" class="size-4" />
                {{ __('careers.role.all_roles') }}
            </a>
        </p>
    </article>
</x-layouts.public>
