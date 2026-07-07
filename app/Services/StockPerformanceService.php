<?php

namespace App\Services;

use App\Models\StockPerformance;
use App\Models\StockPrice;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Rebuilds the {@see StockPerformance} read-model from the raw prices.
 *
 * "Performance" is the percentage return from the first to the last recorded
 * price for a stock:
 *
 *     ((last price − first price) / first price) × 100
 *
 * Percentage (rather than absolute) return is used so stocks priced at very
 * different levels — e.g. one at KES 14 and another at KES 310 — are compared
 * fairly. "First" and "last" are determined by date, not by row order.
 *
 * The result is stored once per import so the dashboard reads a small, indexed
 * table instead of re-aggregating every price on each request.
 */
class StockPerformanceService
{
    /**
     * Recompute every stock's performance and replace the stored projection.
     *
     * @return int  The number of stocks summarised.
     */
    public function rebuild(): int
    {
        $rows = $this->calculate();

        DB::transaction(function () use ($rows): void {
            StockPerformance::query()->delete();

            if ($rows !== []) {
                StockPerformance::insert($rows);
            }
        });

        return count($rows);
    }

    /**
     * Build a performance row for every stock, ready to be inserted.
     *
     * @return list<array<string, mixed>>
     */
    private function calculate(): array
    {
        $now = Carbon::now()->toDateTimeString();

        return StockPrice::query()
            ->orderBy('stock')
            ->orderBy('date')
            ->get(['stock', 'price', 'date'])
            ->groupBy('stock')
            ->map(fn (Collection $prices, string $stock): ?array => $this->rowFor($stock, $prices, $now))
            ->filter()
            ->values()
            ->all();
    }

    /**
     * Compute a single stock's performance row.
     *
     * Returns null when performance cannot be computed — i.e. the opening
     * price is zero or negative, which would make a percentage return
     * meaningless.
     *
     * @param  Collection<int, StockPrice>  $prices  Ordered oldest to newest.
     * @return array<string, mixed>|null
     */
    private function rowFor(string $stock, Collection $prices, string $timestamp): ?array
    {
        $firstPrice = (float) $prices->first()->price;
        $lastPrice = (float) $prices->last()->price;

        if ($firstPrice <= 0) {
            return null;
        }

        $absoluteChange = $lastPrice - $firstPrice;

        return [
            'stock' => $stock,
            'first_price' => $firstPrice,
            'last_price' => $lastPrice,
            'absolute_change' => round($absoluteChange, 2),
            'percentage_gain' => round($absoluteChange / $firstPrice * 100, 2),
            'created_at' => $timestamp,
            'updated_at' => $timestamp,
        ];
    }
}
