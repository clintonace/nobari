{{--
    "My applications" (Phase 11, App\Http\Controllers\Account\ApplicationsController):
    friendly stages, never the recruiters' internal statuses. Each application
    shows a bar (Received → In review → Shortlisted → Assessment → Interview →
    decision) and how it moved, with dates, behind "How your application moved"
    (closed until opened; App\Support\Account\ApplicationJourney). Both stay
    after the application has ended. Styles: resources/css/app.css (journey).
--}}
@use('App\Support\Account\ApplicationJourney')

@php
    $locale = app()->getLocale();
    $date = fn ($value) => $value?->clone()->timezone(config('careers.timezone'))->locale($locale)->isoFormat('LL');
@endphp

<x-layouts.account page="applications" :title="__('account.applications.title')" :intro="__('account.applications.intro')">
    @if ($applications->isEmpty())
        <div class="dash-glass p-6">
            <p class="text-fg">{{ __('account.applications.empty') }}</p>
            <x-button :href="url($locale.'/'.trans('routes.careers', [], $locale))" class="mt-4">{{ __('talent.thanks.roles') }}</x-button>
        </div>
    @else
        <ul class="space-y-4" role="list">
            @foreach ($applications as $application)
                @php
                    $journey = ApplicationJourney::of($application);
                    $progress = $journey->current;
                    $outcome = $journey->outcome();
                @endphp
                <li class="dash-glass p-6">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div>
                            <h2 class="text-base font-semibold text-fg">
                                @if (! $application->is_general && $application->jobRole?->isOpen())
                                    <a href="{{ $application->jobRole->publicUrl($locale) }}" class="hover:text-accent">{{ $application->titleFor($locale) }}</a>
                                @else
                                    {{ $application->is_general ? __('account.applications.general') : $application->titleFor($locale) }}
                                @endif
                            </h2>
                            <p class="mt-0.5 text-sm text-muted">{{ __('account.applications.applied_on', ['date' => $date($application->applied_at)]) }}</p>
                        </div>
                        @include('account.partials.progress-badge', ['progress' => $progress])
                    </div>

                    <p class="mt-4 max-w-3xl text-fg">{{ $progress->explanation() }}</p>

                    {{-- The bar: every stage, then the decision. --}}
                    <ol class="journey-track mt-5" aria-label="{{ __('account.applications.track') }}">
                        @foreach ($journey->stages() as $stage)
                            <li class="journey-stage" data-state="{{ $stage['state'] }}" @if ($stage['state'] === 'current') aria-current="step" @endif>
                                <span class="journey-bar" aria-hidden="true"></span>
                                <span class="journey-label">
                                    {{ $stage['progress']->label() }}
                                    <span class="sr-only">{{ __('account.applications.step_'.$stage['state']) }}</span>
                                </span>
                            </li>
                        @endforeach
                        <li class="journey-stage" data-state="{{ $outcome ? 'current' : 'open' }}" @if ($outcome) data-outcome="{{ $outcome->tone() }}" aria-current="step" @endif>
                            <span class="journey-bar" aria-hidden="true"></span>
                            <span class="journey-label">
                                {{ $outcome?->label() ?? __('account.applications.decision') }}
                                <span class="sr-only">{{ __('account.applications.step_'.($outcome ? 'current' : 'open')) }}</span>
                            </span>
                        </li>
                    </ol>

                    {{-- Every move, with its date, oldest first: closed until the candidate opens it. --}}
                    <details class="journey-details mt-6 border-t border-line pt-4">
                        <summary class="journey-summary">
                            <span>{{ __('account.applications.history') }}</span>
                            <span class="journey-count">{{ trans_choice('account.applications.moves', count($journey->moves())) }}</span>
                            <x-line-icon name="chevron-down" class="journey-chevron size-4" />
                        </summary>
                        <ol class="journey-history mt-4" role="list">
                            @foreach ($journey->moves() as $move)
                                <li class="journey-move" @if ($loop->last) data-last @endif>
                                    <span class="journey-dot" aria-hidden="true"></span>
                                    <span class="font-medium text-fg">{{ $move['progress']->label() }}</span>
                                    <time datetime="{{ $move['at']?->toIso8601String() }}" class="text-sm text-muted">{{ $date($move['at']) }}</time>
                                </li>
                            @endforeach
                        </ol>
                    </details>
                </li>
            @endforeach
        </ul>
    @endif
</x-layouts.account>
