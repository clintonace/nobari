<?php

namespace App\Filament\Widgets;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Daily counts from the activity log, for stat sparklines and the chart.
 */
final class ActivityStats
{
    /**
     * Counts per day for the last $days days (oldest first), e.g. [0, 2, 1, ...].
     *
     * @param  list<string>  $logNames
     * @return list<int>
     */
    public static function daily(array $logNames, int $days, ?string $event = null, ?Carbon $until = null): array
    {
        $until = ($until ?? now())->copy()->endOfDay();
        $from = $until->copy()->subDays($days - 1)->startOfDay();

        $counts = DB::table(config('activitylog.table_name', 'activity_log'))
            ->whereIn('log_name', $logNames)
            ->when($event, fn ($query) => $query->where('event', $event))
            ->whereBetween('created_at', [$from, $until])
            ->selectRaw('DATE(created_at) as day, COUNT(*) as total')
            ->groupBy('day')
            ->pluck('total', 'day');

        return collect(range(0, $days - 1))
            ->map(fn (int $offset) => (int) ($counts[$from->copy()->addDays($offset)->toDateString()] ?? 0))
            ->all();
    }

    /** Percentage change between two totals, or null when there is nothing to compare with. */
    public static function change(int $current, int $previous): ?int
    {
        return $previous === 0 ? null : (int) round(($current - $previous) / $previous * 100);
    }
}
