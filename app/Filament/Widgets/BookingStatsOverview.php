<?php

namespace App\Filament\Widgets;

use App\Services\DashboardStats;
use Carbon\CarbonImmutable;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Number;

class BookingStatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    /**
     * @return array<Stat>
     */
    protected function getStats(): array
    {
        $stats = app(DashboardStats::class);

        // "Last 30 days" = today and the 29 days before it.
        $to = CarbonImmutable::tomorrow();
        $from = $to->subDays(30);

        $revenue = $stats->revenueCents($from, $to);
        $previous = $stats->revenueCents($from->subDays(30), $from);
        $change = $previous > 0 ? ($revenue - $previous) / $previous * 100 : null;

        $now = CarbonImmutable::now();
        $upcomingCount = $stats->bookingCount($now, $now->addDays(7));
        $upcomingRevenue = $stats->revenueCents($now, $now->addDays(7));

        return [
            Stat::make('Revenue (last 30 days)', $this->money($revenue))
                ->description($change === null ? 'No revenue in the 30 days before' : sprintf('%+.0f%% vs the 30 days before', $change))
                ->descriptionIcon($change !== null && $change < 0 ? Heroicon::ArrowTrendingDown : Heroicon::ArrowTrendingUp)
                ->color(match (true) {
                    $change === null => 'gray',
                    $change < 0 => 'danger',
                    default => 'success',
                })
                ->chart(array_map(fn (int $cents) => $cents / 100, array_values($stats->dailyRevenueCents($from, $to)))),

            Stat::make('Occupancy (last 30 days)', Number::percentage($stats->occupancyRate($from, $to) * 100))
                ->description('Booked hours ÷ bookable hours')
                ->descriptionIcon(Heroicon::OutlinedClock),

            Stat::make('Bookings (next 7 days)', Number::format($upcomingCount))
                ->description($this->money($upcomingRevenue).' booked')
                ->descriptionIcon(Heroicon::OutlinedCalendarDays),
        ];
    }

    private function money(int $cents): string
    {
        return (string) Number::currency($cents / 100, 'USD');
    }
}
