<x-filament-widgets::widget>
    @php($actions = $this->getActions())

    @if ($actions)
        <h2 class="mb-3 text-sm font-semibold text-gray-950 dark:text-white">{{ __('admin.dashboard.actions.heading') }}</h2>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ($actions as $action)
                <a href="{{ $action['url'] }}" class="dash-action" style="--tint: {{ $action['tint'] }}">
                    <span class="dash-action-icon">
                        <x-filament::icon :icon="$action['icon']" class="h-5 w-5 text-gray-950 dark:text-white" />
                    </span>
                    <span>
                        <span class="block font-semibold text-gray-950 dark:text-white">{{ $action['label'] }}</span>
                        <span class="mt-1 block text-sm text-gray-600 dark:text-gray-300">{{ $action['description'] }}</span>
                    </span>
                </a>
            @endforeach
        </div>
    @endif
</x-filament-widgets::widget>
