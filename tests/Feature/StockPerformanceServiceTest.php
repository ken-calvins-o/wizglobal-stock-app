<?php

use App\Models\StockPerformance;
use App\Models\StockPrice;
use App\Services\StockPerformanceService;

/**
 * Seed a stock with a chronological list of [date => price] points.
 *
 * @param  array<string, float>  $pricesByDate
 */
function seedStock(string $stock, array $pricesByDate): void
{
    foreach ($pricesByDate as $date => $price) {
        StockPrice::factory()->forStock($stock, $price, $date)->create();
    }
}

beforeEach(function () {
    $this->service = app(StockPerformanceService::class);
});

it('stores a performance row per stock with correct figures', function () {
    seedStock('Doubler', ['2019-01-01' => 10, '2019-01-31' => 20]);
    seedStock('Faller', ['2019-01-01' => 50, '2019-01-31' => 25]);

    $count = $this->service->rebuild();

    expect($count)->toBe(2)
        ->and(StockPerformance::count())->toBe(2);

    $doubler = StockPerformance::firstWhere('stock', 'Doubler');
    expect($doubler->first_price)->toBe(10.0)
        ->and($doubler->last_price)->toBe(20.0)
        ->and($doubler->absolute_change)->toBe(10.0)
        ->and($doubler->percentage_gain)->toBe(100.0);

    $faller = StockPerformance::firstWhere('stock', 'Faller');
    expect($faller->absolute_change)->toBe(-25.0)
        ->and($faller->percentage_gain)->toBe(-50.0);
});

it('uses the earliest and latest date, not insertion order', function () {
    // Insert the latest date first to prove ordering is by date.
    StockPrice::factory()->forStock('Safaricom', 30, '2019-01-31')->create();
    StockPrice::factory()->forStock('Safaricom', 20, '2019-01-15')->create();
    StockPrice::factory()->forStock('Safaricom', 10, '2019-01-01')->create();

    $this->service->rebuild();

    $performance = StockPerformance::firstWhere('stock', 'Safaricom');
    expect($performance->first_price)->toBe(10.0)   // 2019-01-01
        ->and($performance->last_price)->toBe(30.0) // 2019-01-31
        ->and($performance->percentage_gain)->toBe(200.0);
});

it('excludes stocks whose opening price is zero', function () {
    seedStock('Zero Start', ['2019-01-01' => 0, '2019-01-31' => 50]);
    seedStock('Normal', ['2019-01-01' => 10, '2019-01-31' => 11]);

    $this->service->rebuild();

    expect(StockPerformance::pluck('stock')->all())->toBe(['Normal']);
});

it('replaces the previous projection on each rebuild', function () {
    StockPerformance::factory()->create(['stock' => 'Old Corp']);
    seedStock('Safaricom', ['2019-01-01' => 10, '2019-01-02' => 12]);

    $this->service->rebuild();

    expect(StockPerformance::count())->toBe(1)
        ->and(StockPerformance::where('stock', 'Old Corp')->exists())->toBeFalse();
});

it('stores nothing when there are no prices', function () {
    expect($this->service->rebuild())->toBe(0)
        ->and(StockPerformance::count())->toBe(0);
});
