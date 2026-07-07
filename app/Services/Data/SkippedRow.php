<?php

namespace App\Services\Data;

/**
 * A single CSV row that failed validation and was skipped during import.
 */
readonly class SkippedRow
{
    public function __construct(
        public int $lineNumber,
        public string $reason,
    ) {}
}
