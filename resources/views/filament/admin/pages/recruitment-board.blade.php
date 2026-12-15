{{--
    Recruitment board (App\Filament\Pages\RecruitmentBoard).
    Drag and drop: HTML5 drag events with Alpine; a drop calls moveApplication().
    The "Move to" menu on each card does the same for keyboard and touch users.
    New is locked: no drops into it, its cards cannot be moved.
--}}
@php
    $columns = $this->getColumns();
    $canMove = $this->canMove();
    $moveOptions = $this->getMoveOptions();
    $limit = (int) config('talent.recruitment.board_limit');
    $timezone = config('careers.timezone');
    $filtered = filled($role) || filled($reviewer) || filled(trim($search));
@endphp

<x-filament-panels::page>
    {{-- Filters --}}
    <div class="glass-dash grid gap-3 p-4 sm:grid-cols-2 xl:grid-cols-[minmax(0,2fr)_minmax(0,1fr)_minmax(0,1fr)_auto] xl:items-end">
        <label class="grid gap-1.5">
            <span class="text-sm font-medium text-gray-950 dark:text-white">{{ __('admin.recruitment.board.search') }}</span>
            <x-filament::input.wrapper prefix-icon="heroicon-m-magnifying-glass">
                <x-filament::input
                    type="search"
                    wire:model.live.debounce.400ms="search"
                    :placeholder="__('admin.recruitment.search_placeholder')"
                    maxlength="200"
                />
            </x-filament::input.wrapper>
        </label>

        <label class="grid gap-1.5">
            <span class="text-sm font-medium text-gray-950 dark:text-white">{{ __('admin.applications.fields.role') }}</span>
            <x-filament::input.wrapper>
                <x-filament::input.select wire:model.live="role">
                    <option value="">{{ __('admin.recruitment.filters.all') }}</option>
                    @foreach ($this->getRoleOptions() as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </x-filament::input.select>
            </x-filament::input.wrapper>
        </label>

        <label class="grid gap-1.5">
            <span class="text-sm font-medium text-gray-950 dark:text-white">{{ __('admin.recruitment.fields.reviewer') }}</span>
            <x-filament::input.wrapper>
                <x-filament::input.select wire:model.live="reviewer">
                    <option value="">{{ __('admin.recruitment.filters.all') }}</option>
                    @foreach ($this->getReviewerOptions() as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </x-filament::input.select>
            </x-filament::input.wrapper>
        </label>

        @if ($filtered)
            <x-filament::button color="gray" wire:click="resetFilters" icon="heroicon-m-x-mark">
                {{ __('admin.recruitment.filters.reset') }}
            </x-filament::button>
        @endif
    </div>

    @if (! $canMove)
        <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('admin.recruitment.board.read_only') }}</p>
    @endif

    {{-- Board --}}
    <div
        x-data="{
            dragging: null,
            over: null,
            drop(status) {
                const id = this.dragging;
                this.dragging = null;
                this.over = null;
                if (id !== null) $wire.moveApplication(id, status);
            },
        }"
        class="nb-board"
        wire:loading.class="opacity-70"
        wire:target="moveApplication,search,role,reviewer"
        aria-label="{{ __('admin.recruitment.board.title') }}"
    >
        @foreach ($columns as $column)
            @php
                $status = $column['status'];
                $locked = $status === \App\Support\Talent\ApplicationStatus::New;
                $droppable = $canMove && ! $locked;
            @endphp

            <section
                wire:key="board-column-{{ $status->value }}"
                class="nb-board-column glass-dash"
                data-status="{{ $status->value }}"
                data-locked="{{ $locked ? 'true' : 'false' }}"
                aria-labelledby="board-column-{{ $status->value }}"
                @if ($droppable)
                    x-on:dragover.prevent="if (dragging !== null) { over = '{{ $status->value }}'; $event.dataTransfer.dropEffect = 'move' }"
                    x-on:dragleave="if (! $el.contains($event.relatedTarget)) over = null"
                    x-on:drop.prevent="drop('{{ $status->value }}')"
                    x-bind:data-over="over === '{{ $status->value }}'"
                @endif
            >
                <header class="flex items-center justify-between gap-2 px-4 pt-4 pb-3">
                    <h2 id="board-column-{{ $status->value }}" class="flex items-center gap-2 text-sm font-semibold text-gray-950 dark:text-white">
                        <x-filament::badge :color="$status->color()" size="sm">{{ $column['count'] }}</x-filament::badge>
                        {{ $status->label() }}
                    </h2>
                    @if ($locked)
                        <x-filament::icon
                            icon="heroicon-m-lock-closed"
                            class="size-4 text-gray-400"
                            x-tooltip="{ content: @js(__('admin.recruitment.board.new_locked')), theme: $store.theme }"
                        />
                    @endif
                </header>

                @if ($locked)
                    <p class="px-4 pb-3 text-xs text-gray-500 dark:text-gray-400">{{ __('admin.recruitment.board.new_help') }}</p>
                @endif

                <div class="nb-board-cards">
                    @forelse ($column['cards'] as $application)
                        @php
                            $candidate = $application->candidate;
                            $url = $this->candidateUrl($application);
                            $draggable = $droppable;
                        @endphp

                        <article
                            wire:key="board-card-{{ $application->getKey() }}"
                            class="nb-board-card"
                            data-application="{{ $application->getKey() }}"
                            @if ($draggable)
                                draggable="true"
                                x-on:dragstart="dragging = {{ $application->getKey() }}; $event.dataTransfer.effectAllowed = 'move'; $event.dataTransfer.setData('text/plain', '{{ $application->getKey() }}')"
                                x-on:dragend="dragging = null; over = null"
                                x-bind:data-dragging="dragging === {{ $application->getKey() }}"
                            @endif
                        >
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    @if ($url)
                                        <a href="{{ $url }}" class="block truncate text-sm font-semibold text-gray-950 hover:text-primary-600 hover:underline dark:text-white dark:hover:text-primary-400" draggable="false">{{ $candidate->name }}</a>
                                    @else
                                        <span class="block truncate text-sm font-semibold text-gray-950 dark:text-white">{{ $candidate->name }}</span>
                                    @endif
                                    <p class="truncate text-xs text-gray-500 dark:text-gray-400">{{ $candidate->job_title }}</p>
                                </div>
                                @if (! $candidate->isVerified())
                                    <x-filament::badge color="gray" size="sm">{{ __('admin.recruitment.board.unconfirmed') }}</x-filament::badge>
                                @endif
                            </div>

                            <p class="mt-2 flex items-center gap-1.5 text-xs text-gray-700 dark:text-gray-300">
                                <x-filament::icon icon="heroicon-m-briefcase" class="size-3.5 shrink-0 text-gray-400" />
                                <span class="truncate">{{ $application->displayTitle() }}</span>
                            </p>

                            @if ($candidate->tags->isNotEmpty())
                                <div class="mt-2 flex flex-wrap gap-1">
                                    @foreach ($candidate->tags->take(3) as $tag)
                                        <x-filament::badge color="primary" size="sm">{{ $tag->name }}</x-filament::badge>
                                    @endforeach
                                    @if ($candidate->tags->count() > 3)
                                        <x-filament::badge color="gray" size="sm">+{{ $candidate->tags->count() - 3 }}</x-filament::badge>
                                    @endif
                                </div>
                            @endif

                            <div class="mt-3 flex items-center justify-between gap-2 text-xs text-gray-500 dark:text-gray-400">
                                <span class="flex min-w-0 items-center gap-1">
                                    <x-filament::icon icon="heroicon-m-user-circle" class="size-3.5 shrink-0" />
                                    <span class="truncate">{{ $application->reviewer?->name ?? __('admin.recruitment.no_reviewer') }}</span>
                                </span>
                                <time datetime="{{ $application->status_changed_at?->toIso8601String() }}" title="{{ $application->status_changed_at?->timezone($timezone)->format('j M Y, H:i') }}" class="shrink-0">
                                    {{ $application->status_changed_at?->diffForHumans(short: true) }}
                                </time>
                            </div>

                            @if ($draggable)
                                <label class="mt-3 block">
                                    <span class="sr-only">{{ __('admin.recruitment.board.move_to_for', ['name' => $candidate->name]) }}</span>
                                    <select
                                        class="nb-board-move"
                                        x-on:change="if ($event.target.value) { $wire.moveApplication({{ $application->getKey() }}, $event.target.value); $event.target.value = '' }"
                                    >
                                        <option value="">{{ __('admin.recruitment.board.move_to') }}</option>
                                        @foreach ($moveOptions as $value => $label)
                                            @continue($value === $status->value)
                                            <option value="{{ $value }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </label>
                            @endif
                        </article>
                    @empty
                        <p class="rounded-xl border border-dashed border-gray-300 px-3 py-6 text-center text-xs text-gray-500 dark:border-white/10 dark:text-gray-400">
                            {{ $droppable ? __('admin.recruitment.board.empty_drop') : __('admin.recruitment.board.empty') }}
                        </p>
                    @endforelse

                    @if ($column['count'] > $limit)
                        <a href="{{ \App\Filament\Resources\Applications\ApplicationResource::getUrl('index', ['filters' => ['status' => ['values' => [$status->value]]]]) }}" class="text-center text-xs font-medium text-primary-600 hover:underline dark:text-primary-400">
                            {{ __('admin.recruitment.board.more', ['shown' => $limit, 'total' => $column['count']]) }}
                        </a>
                    @endif
                </div>
            </section>
        @endforeach
    </div>

</x-filament-panels::page>
