{{--
    Dashboard overview (Phase 11, App\Http\Controllers\Account\DashboardController):
    glass stat cards, the latest applications and open roles that match the profile.
--}}
@use('App\Support\Account\AccountUrls')
@use('App\Support\Account\ApplicationProgress')

@php
    $locale = app()->getLocale();
    $date = fn ($value) => $value?->clone()->timezone(config('careers.timezone'))->locale($locale)->isoFormat('LL');

    $stats = [
        [
            'label' => __('account.overview.stats.applications'),
            'icon' => 'briefcase',
            'value' => $activeCount,
            'note' => trans_choice('account.overview.stats.applications_total', $totalCount, ['count' => $totalCount]),
            'href' => AccountUrls::to('account_applications'),
        ],
        [
            'label' => __('account.overview.stats.cv'),
            'icon' => 'file-text',
            'value' => $candidate->cv_path ? __('account.overview.stats.cv_on_file') : __('account.overview.stats.cv_missing'),
            'note' => $candidate->cv_uploaded_at ? __('account.overview.stats.cv_updated', ['date' => $date($candidate->cv_uploaded_at)]) : null,
            'href' => AccountUrls::to('account_cv'),
        ],
        [
            'label' => __('account.overview.stats.german'),
            'icon' => 'book',
            'value' => $candidate->german_level?->label() ?? __('account.overview.stats.not_set'),
            'note' => $candidate->german_level ? null : __('account.overview.stats.german_hint'),
            'href' => AccountUrls::to('account_profile'),
        ],
        [
            'label' => __('account.overview.stats.alerts'),
            'icon' => 'mail',
            'value' => $candidate->job_alerts ? __('account.alerts.on') : __('account.alerts.off'),
            'note' => $candidate->job_alerts ? __('account.overview.stats.alerts_on_note') : __('account.overview.stats.alerts_off_note'),
            'href' => AccountUrls::to('account_alerts'),
        ],
    ];
@endphp

<x-layouts.account page="overview" :title="__('account.overview.title', ['name' => $candidate->firstName()])" :intro="__('account.overview.intro')">
    {{-- Stat cards --}}
    <ul class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4" role="list">
        @foreach ($stats as $stat)
            <li class="dash-glass dash-stat relative rounded-2xl p-6">
                <div class="flex items-center justify-between gap-3 text-sm text-muted">
                    <span>{{ $stat['label'] }}</span>
                    <x-line-icon :name="$stat['icon']" class="size-5 text-accent" />
                </div>
                <p class="mt-2 text-3xl font-semibold tracking-tight text-fg">
                    <a href="{{ $stat['href'] }}" class="after:absolute after:inset-0 after:rounded-2xl focus-visible:outline-none">{{ $stat['value'] }}</a>
                </p>
                @if ($stat['note'])
                    <p class="mt-1 text-sm text-muted">{{ $stat['note'] }}</p>
                @endif
            </li>
        @endforeach
    </ul>

    <div class="mt-8 grid gap-6 lg:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
        {{-- Latest applications --}}
        <section class="dash-glass p-6" aria-labelledby="recent-title">
            <div class="flex items-center justify-between gap-4">
                <h2 id="recent-title" class="text-base font-semibold text-fg">{{ __('account.overview.recent') }}</h2>
                <a href="{{ AccountUrls::to('account_applications') }}" class="text-sm font-semibold text-accent hover:underline">{{ __('account.overview.all_applications') }}</a>
            </div>

            @if ($recentApplications->isEmpty())
                <p class="mt-4 text-muted">{{ __('account.applications.empty') }}</p>
            @else
                <ul class="mt-4 divide-y divide-line" role="list">
                    @foreach ($recentApplications as $application)
                        @php($progress = ApplicationProgress::for($application->status))
                        <li class="flex flex-wrap items-center justify-between gap-3 py-4">
                            <div>
                                <p class="font-semibold text-fg">{{ $application->is_general ? __('account.applications.general') : $application->titleFor($locale) }}</p>
                                <p class="text-sm text-muted">{{ __('account.applications.applied_on', ['date' => $date($application->applied_at)]) }}</p>
                            </div>
                            @include('account.partials.progress-badge', ['progress' => $progress])
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        {{-- Matching roles --}}
        <section class="dash-glass p-6" aria-labelledby="matches-title">
            <h2 id="matches-title" class="text-base font-semibold text-fg">{{ __('account.overview.matches') }}</h2>
            <p class="mt-1 text-sm text-muted">{{ __('account.overview.matches_intro') }}</p>

            @if ($matchingRoles->isEmpty())
                <p class="mt-4 text-muted">{{ __('account.overview.no_matches') }}</p>
                <x-button :href="url($locale.'/'.trans('routes.careers', [], $locale))" variant="ghost" class="mt-4">{{ __('talent.thanks.roles') }}</x-button>
            @else
                <ul class="mt-4 space-y-3" role="list">
                    @foreach ($matchingRoles as $role)
                        <li class="rounded-xl border border-line p-4">
                            <p class="font-semibold text-fg">
                                <a href="{{ $role->publicUrl($locale) }}" class="hover:text-accent">{{ $role->translated('title', $locale) }}</a>
                            </p>
                            <p class="mt-0.5 text-sm text-muted">{{ $role->location($locale) }}</p>
                            <a href="{{ AccountUrls::to('account_apply', ['slug' => $role->slug]) }}" class="mt-3 inline-flex min-h-11 items-center gap-2 text-sm font-semibold text-accent hover:underline">
                                {{ __('account.apply.quick') }}
                                <span class="sr-only">: {{ $role->translated('title', $locale) }}</span>
                                <x-line-icon name="arrow-right" class="size-4" />
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
</x-layouts.account>
