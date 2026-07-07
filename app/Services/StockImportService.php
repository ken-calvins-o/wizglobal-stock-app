<?php

namespace App\Services;

use App\Models\StockPrice;
use App\Services\Data\ImportResult;
use App\Services\Data\SkippedRow;
use App\Services\Exceptions\InvalidStockCsvException;
use DateTimeImmutable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Imports a "stock prices" CSV into the database.
 *
 * The CSV is expected to have `stock`, `price` and `date` columns (in any
 * order). Structural problems — an unreadable file, no header, or a missing
 * required column — abort the whole import via {@see InvalidStockCsvException}.
 * Individual malformed rows never abort the import; they are skipped and
 * reported back on the {@see ImportResult}.
 *
 * Importing replaces any previously imported prices so the resulting dataset
 * always reflects the most recently uploaded file.
 */
class StockImportService
{
    /**
     * Columns that must be present in the CSV header.
     *
     * @var list<string>
     */
    private const REQUIRED_COLUMNS = ['stock', 'price', 'date'];

    /**
     * Number of rows buffered before each bulk insert.
     */
    private const INSERT_CHUNK_SIZE = 500;

    /**
     * The date format every `date` cell must match.
     */
    private const DATE_FORMAT = 'Y-m-d';

    public function import(string $path): ImportResult
    {
        $handle = @fopen($path, 'r');

        if ($handle === false) {
            throw InvalidStockCsvException::unreadable($path);
        }

        try {
            return $this->readAndStore($handle);
        } finally {
            fclose($handle);
        }
    }

    /**
     * @param  resource  $handle
     */
    private function readAndStore($handle): ImportResult
    {
        $columnMap = $this->mapColumns($handle);

        /** @var list<array{stock: string, price: float, date: string, created_at: string, updated_at: string}> $buffer */
        $buffer = [];
        $importedCount = 0;

        /** @var list<SkippedRow> $skippedRows */
        $skippedRows = [];

        $lineNumber = 1; // The header occupies line 1.
        $now = Carbon::now()->toDateTimeString();

        return DB::transaction(function () use ($handle, $columnMap, $now, &$buffer, &$importedCount, &$skippedRows, &$lineNumber): ImportResult {
            // Replace previously imported data so the dataset mirrors this upload.
            StockPrice::query()->delete();

            while (($row = $this->readRow($handle)) !== false) {
                $lineNumber++;

                if ($this->isBlankRow($row)) {
                    continue;
                }

                $parsed = $this->parseRow($row, $columnMap, $lineNumber);

                if ($parsed instanceof SkippedRow) {
                    $skippedRows[] = $parsed;

                    continue;
                }

                $buffer[] = [...$parsed, 'created_at' => $now, 'updated_at' => $now];

                if (count($buffer) >= self::INSERT_CHUNK_SIZE) {
                    StockPrice::insert($buffer);
                    $importedCount += count($buffer);
                    $buffer = [];
                }
            }

            if ($buffer !== []) {
                StockPrice::insert($buffer);
                $importedCount += count($buffer);
            }

            return new ImportResult($importedCount, $skippedRows);
        });
    }

    /**
     * Read the header row and resolve the index of each required column.
     *
     * @param  resource  $handle
     * @return array<string, int>  Column name => zero-based index.
     */
    private function mapColumns($handle): array
    {
        $header = $this->readRow($handle);

        if ($header === false || $this->isBlankRow($header)) {
            throw InvalidStockCsvException::empty();
        }

        $normalized = array_map(
            fn (?string $column): string => strtolower(trim((string) $column)),
            $header
        );

        $columnMap = [];
        $missing = [];

        foreach (self::REQUIRED_COLUMNS as $column) {
            $index = array_search($column, $normalized, strict: true);

            if ($index === false) {
                $missing[] = $column;

                continue;
            }

            $columnMap[$column] = $index;
        }

        if ($missing !== []) {
            throw InvalidStockCsvException::missingColumns($missing);
        }

        return $columnMap;
    }

    /**
     * Validate and normalize a single data row.
     *
     * @param  list<string|null>  $row
     * @param  array<string, int>  $columnMap
     * @return array{stock: string, price: float, date: string}|SkippedRow
     */
    private function parseRow(array $row, array $columnMap, int $lineNumber): array|SkippedRow
    {
        $stock = trim((string) ($row[$columnMap['stock']] ?? ''));
        $priceValue = trim((string) ($row[$columnMap['price']] ?? ''));
        $dateValue = trim((string) ($row[$columnMap['date']] ?? ''));

        if ($stock === '') {
            return new SkippedRow($lineNumber, 'Missing stock name.');
        }

        if (! is_numeric($priceValue) || (float) $priceValue < 0) {
            return new SkippedRow($lineNumber, "Invalid price: \"{$priceValue}\".");
        }

        if (! $this->isValidDate($dateValue)) {
            return new SkippedRow($lineNumber, "Invalid date: \"{$dateValue}\".");
        }

        return [
            'stock' => $stock,
            'price' => (float) $priceValue,
            'date' => $dateValue,
        ];
    }

    /**
     * Read one CSV record.
     *
     * The `$escape` argument is passed explicitly (and disabled) because its
     * default is deprecated as of PHP 8.4 and the legacy escaping behaviour is
     * undesirable for standard CSV data.
     *
     * @param  resource  $handle
     * @return list<string|null>|false
     */
    private function readRow($handle): array|false
    {
        return fgetcsv($handle, escape: '');
    }

    /**
     * A row is blank when it holds no cells, or a single empty cell — the
     * shape PHP returns for an empty line.
     *
     * @param  list<string|null>  $row
     */
    private function isBlankRow(array $row): bool
    {
        return $row === [] || (count($row) === 1 && trim((string) $row[0]) === '');
    }

    private function isValidDate(string $value): bool
    {
        // Native parsing (rather than Carbon) so malformed input — including
        // "trailing data" like 02-01-2019 — is reported via getLastErrors()
        // instead of throwing.
        $date = DateTimeImmutable::createFromFormat('!'.self::DATE_FORMAT, $value);
        $errors = DateTimeImmutable::getLastErrors();

        if ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0)) {
            return false;
        }

        return $date !== false;
    }
}
