<?php

namespace App\Filament\Widgets;

use App\Models\Faq;
use App\Models\MediaAsset;
use App\Models\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Number;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Dashboard: the row of glass stat cards.
 */
class ContentOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected ?string $pollingInterval = null;

    protected int|array|null $columns = ['md' => 2, 'lg' => 3, '2xl' => 6];

    protected function getStats(): array
    {
        $pages = Page::query()->get();
        $faqs = Faq::query()->get();
        $livePages = $pages->filter->isLive()->count();
        $toCheck = $pages->filter->hasTranslationGaps()->count() + $faqs->filter->hasTranslationGaps()->count();

        return [
            Stat::make(__('admin.dashboard.stats.live_pages'), "{$livePages} / {$pages->count()}")
                ->description(trans_choice('admin.dashboard.stats.not_live', $pages->count() - $livePages, ['count' => $pages->count() - $livePages]))
                ->descriptionIcon(Heroicon::OutlinedDocumentText)
                ->color($livePages === $pages->count() ? 'success' : 'warning'),

            Stat::make(__('admin.dashboard.stats.faqs'), (string) $faqs->where('is_published', true)->count())
                ->description(trans_choice('admin.dashboard.stats.hidden_faqs', $faqs->where('is_published', false)->count(), ['count' => $faqs->where('is_published', false)->count()]))
                ->descriptionIcon(Heroicon::OutlinedQuestionMarkCircle)
                ->color('gray'),

            Stat::make(__('admin.dashboard.stats.translations'), (string) $toCheck)
                ->description(__('admin.dashboard.stats.translations_help'))
                ->descriptionIcon($toCheck > 0 ? Heroicon::OutlinedLanguage : Heroicon::OutlinedCheckCircle)
                ->color($toCheck > 0 ? 'warning' : 'success'),

            Stat::make(__('admin.dashboard.stats.media'), (string) MediaAsset::query()->count())
                ->description(Number::fileSize((int) Media::query()->where('model_type', (new MediaAsset)->getMorphClass())->sum('size')))
                ->descriptionIcon(Heroicon::OutlinedPhoto)
                ->color('gray'),

            $this->trendStat(__('admin.dashboard.stats.sign_ins'), ['auth'], 'login'),

            $this->trendStat(__('admin.dashboard.stats.edits'), ['content', 'settings', 'recruitment']),
        ];
    }

    /** Last 7 days, with the change against the 7 days before and a sparkline. */
    private function trendStat(string $label, array $logNames, ?string $event = null): Stat
    {
        $days = ActivityStats::daily($logNames, 14, $event);
        $current = array_sum(array_slice($days, 7));
        $previous = array_sum(array_slice($days, 0, 7));
        $change = ActivityStats::change($current, $previous);

        $stat = Stat::make($label, (string) $current)
            ->chart(array_slice($days, 7))
            ->color($change === null || $change >= 0 ? 'success' : 'danger');

        if ($change === null) {
            return $stat->description(__('admin.dashboard.stats.last_7_days'));
        }

        return $stat
            ->description(__('admin.dashboard.stats.vs_last_week', ['change' => ($change > 0 ? '+' : '').$change]))
            ->descriptionIcon($change >= 0 ? Heroicon::ArrowTrendingUp : Heroicon::ArrowTrendingDown);
    }
}
