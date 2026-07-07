<?php

namespace App\Services\Data;

/**
 * The outcome of importing a stock prices CSV: how many rows were stored
 * and which rows were skipped (with the reason for each).
 */
readonly class ImportResult
{
    /**
     * @param  list<SkippedRow>  $skippedRows
     */
    public function __construct(
        public int $importedCount,
        public array $skippedRows = [],
    ) {}

    public function skippedCount(): int
    {
        return count($this->skippedRows);
    }

    public function hasSkippedRows(): bool
    {
        return $this->skippedRows !== [];
    }
}
