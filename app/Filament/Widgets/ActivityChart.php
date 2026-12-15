<?php

namespace App\Filament\Widgets;

use Filament\Widgets\ChartWidget;

/**
 * Dashboard: the large chart panel. Sign-ins and content changes, last 30 days.
 */
class ActivityChart extends ChartWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    protected ?string $maxHeight = '280px';

    protected ?string $pollingInterval = null;

    public function getHeading(): string
    {
        return __('admin.dashboard.chart.heading');
    }

    public function getDescription(): ?string
    {
        return __('admin.dashboard.chart.description');
    }

    protected function getType(): string
    {
        return 'line';
    }

    protected function getData(): array
    {
        $days = 30;

        return [
            'datasets' => [
                [
                    'label' => __('admin.dashboard.chart.sign_ins'),
                    'data' => ActivityStats::daily(['auth'], $days, 'login'),
                    'borderColor' => '#3ddc97',
                    'backgroundColor' => 'rgba(61, 220, 151, 0.15)',
                    'fill' => true,
                    'tension' => 0.35,
                    'pointRadius' => 0,
                ],
                [
                    'label' => __('admin.dashboard.chart.edits'),
                    'data' => ActivityStats::daily(['content', 'settings', 'recruitment'], $days),
                    'borderColor' => '#38bdf8',
                    'backgroundColor' => 'rgba(56, 189, 248, 0.08)',
                    'fill' => true,
                    'tension' => 0.35,
                    'pointRadius' => 0,
                ],
            ],
            'labels' => collect(range($days - 1, 0))
                ->map(fn (int $ago) => now()->subDays($ago)->translatedFormat('j M'))
                ->all(),
        ];
    }

    protected function getOptions(): array
    {
        return [
            'plugins' => ['legend' => ['position' => 'bottom']],
            'scales' => [
                'y' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]],
                'x' => ['grid' => ['display' => false], 'ticks' => ['maxTicksLimit' => 8]],
            ],
            'interaction' => ['intersect' => false, 'mode' => 'index'],
        ];
    }
}
