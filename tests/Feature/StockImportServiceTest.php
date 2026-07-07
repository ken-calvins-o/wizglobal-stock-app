<?php

use App\Models\StockPerformance;
use App\Models\StockPrice;
use App\Services\Exceptions\InvalidStockCsvException;
use App\Services\StockImportService;
use App\Services\StockPerformanceService;

/**
 * Write a CSV to a temporary file and return its path.
 */
function csvFixture(string $contents): string
{
    $path = tempnam(sys_get_temp_dir(), 'stock_csv_');
    file_put_contents($path, $contents);

    return $path;
}

beforeEach(function () {
    $this->service = app(StockImportService::class);
});

it('imports valid rows into the database', function () {
    $path = csvFixture(<<<'CSV'
    stock,price,date
    Safaricom,25.50,2019-01-02
    Safaricom,27.00,2019-01-03
    KCB Bank,38.00,2019-01-02
    CSV);

    $result = $this->service->import($path);

    expect($result->importedCount)->toBe(3)
        ->and($result->hasSkippedRows())->toBeFalse()
        ->and(StockPrice::count())->toBe(3);

    expect(StockPrice::where('stock', 'Safaricom')->where('date', '2019-01-02')->value('price'))
        ->toEqual('25.50');
});

it('skips invalid rows and reports the reason and line number', function () {
    $path = csvFixture(<<<'CSV'
    stock,price,date
    Safaricom,25.50,2019-01-02
    ,30.00,2019-01-03
    KCB Bank,not-a-number,2019-01-02
    Equity Bank,40.00,02-01-2019
    Absa,,2019-01-04
    CSV);

    $result = $this->service->import($path);

    expect($result->importedCount)->toBe(1)
        ->and($result->skippedCount())->toBe(4)
        ->and(StockPrice::count())->toBe(1);

    $lines = collect($result->skippedRows)->pluck('lineNumber');
    expect($lines)->toEqual(collect([3, 4, 5, 6]));

    expect($result->skippedRows[0]->reason)->toContain('Missing stock name');
    expect($result->skippedRows[1]->reason)->toContain('Invalid price');
    expect($result->skippedRows[2]->reason)->toContain('Invalid date');
});

it('ignores blank lines without reporting them as skipped', function () {
    $path = csvFixture("stock,price,date\nSafaricom,25.50,2019-01-02\n\nKCB Bank,38.00,2019-01-02\n");

    $result = $this->service->import($path);

    expect($result->importedCount)->toBe(2)
        ->and($result->skippedCount())->toBe(0);
});

it('resolves columns regardless of their order', function () {
    $path = csvFixture(<<<'CSV'
    date,stock,price
    2019-01-02,Safaricom,25.50
    CSV);

    $this->service->import($path);

    $record = StockPrice::first();
    expect($record->stock)->toBe('Safaricom')
        ->and($record->date->toDateString())->toBe('2019-01-02')
        ->and((float) $record->price)->toBe(25.50);
});

it('replaces previously imported data on each import', function () {
    StockPrice::factory()->forStock('Old Corp', 10, '2019-01-01')->create();

    $path = csvFixture("stock,price,date\nSafaricom,25.50,2019-01-02\n");

    $this->service->import($path);

    expect(StockPrice::count())->toBe(1)
        ->and(StockPrice::where('stock', 'Old Corp')->exists())->toBeFalse();
});

it('throws when a required column is missing', function () {
    $path = csvFixture("stock,date\nSafaricom,2019-01-02\n");

    expect(fn () => $this->service->import($path))
        ->toThrow(InvalidStockCsvException::class, 'price');
});

it('throws when the file is empty', function () {
    $path = csvFixture('');

    expect(fn () => $this->service->import($path))
        ->toThrow(InvalidStockCsvException::class);
});

it('throws when the file cannot be read', function () {
    expect(fn () => $this->service->import('/path/does/not/exist.csv'))
        ->toThrow(InvalidStockCsvException::class);
});

it('feeds the performance projection after import', function () {
    $path = csvFixture(<<<'CSV'
    stock,price,date
    Safaricom,20.00,2019-01-02
    Safaricom,25.00,2019-01-31
    CSV);

    $this->service->import($path);
    app(StockPerformanceService::class)->rebuild();

    expect(StockPerformance::firstWhere('stock', 'Safaricom')->percentage_gain)
        ->toBe(25.0);
});
