<?php

namespace App\Filament\Widgets;

use App\Services\DashboardStats;
use Carbon\CarbonImmutable;
use Filament\Widgets\ChartWidget;

class WeeklyBookingsChart extends ChartWidget
{
    protected static ?int $sort = 2;

    protected ?string $heading = 'Bookings per day';

    protected int|string|array $columnSpan = 'full';

    protected ?string $maxHeight = '300px';

    public ?string $filter = 'this';

    /**
     * @return array<string, string>
     */
    protected function getFilters(): ?array
    {
        return [
            'last' => 'Last week',
            'this' => 'This week',
            'next' => 'Next week',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function getData(): array
    {
        $weekStart = CarbonImmutable::now()->startOfWeek()->addWeeks(match ($this->filter) {
            'last' => -1,
            'next' => 1,
            default => 0,
        });

        $days = app(DashboardStats::class)->bookingsPerDay($weekStart, $weekStart->addWeek());

        return [
            'datasets' => [
                [
                    'label' => 'Booked',
                    'data' => array_column($days, 'booked'),
                    'backgroundColor' => '#6366f1',
                ],
                [
                    'label' => 'Cancelled',
                    'data' => array_column($days, 'cancelled'),
                    'backgroundColor' => '#fca5a5',
                ],
            ],
            'labels' => array_map(fn (string $day) => CarbonImmutable::parse($day)->format('D j M'), array_keys($days)),
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }

    /**
     * @return array<string, mixed>
     */
    protected function getOptions(): array
    {
        return [
            'scales' => [
                'x' => ['stacked' => true],
                'y' => ['stacked' => true, 'beginAtZero' => true, 'ticks' => ['precision' => 0]],
            ],
        ];
    }
}
