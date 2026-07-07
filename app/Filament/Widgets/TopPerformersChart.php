<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\StockDashboard;
use App\Models\StockPerformance;
use Filament\Widgets\ChartWidget;
use Livewire\Attributes\On;

class TopPerformersChart extends ChartWidget
{
    /**
     * Number of top performers to plot.
     */
    private const TOP_LIMIT = 5;

    /**
     * Registered explicitly on {@see StockDashboard}; kept off panel-wide
     * widget discovery so it does not appear on the default dashboard.
     */
    protected static bool $isDiscovered = false;

    protected ?string $heading = 'Top 5 performers';

    public function getDescription(): ?string
    {
        return 'Best percentage price gain over the imported period.';
    }

    /**
     * Re-render (and therefore recompute {@see getData()}) once a fresh
     * import has been stored.
     */
    #[On(StockDashboard::IMPORTED_EVENT)]
    public function refresh(): void {}

    /**
     * @return array{datasets: list<array<string, mixed>>, labels: list<string>}
     */
    protected function getData(): array
    {
        $performers = StockPerformance::query()
            ->orderByDesc('percentage_gain')
            ->limit(self::TOP_LIMIT)
            ->get(['stock', 'percentage_gain']);

        return [
            'datasets' => [
                [
                    'label' => '% gain over period',
                    'data' => $performers->pluck('percentage_gain')->all(),
                    'backgroundColor' => '#f59e0b',
                    'borderColor' => '#b45309',
                ],
            ],
            'labels' => $performers->pluck('stock')->all(),
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
