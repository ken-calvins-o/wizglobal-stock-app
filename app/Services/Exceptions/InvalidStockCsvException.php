<?php

namespace App\Services\Exceptions;

use RuntimeException;

/**
 * Thrown when a CSV cannot be imported at all — e.g. it is unreadable,
 * empty, or missing one of the required columns. Row-level problems do
 * not throw; they are collected and skipped instead.
 */
class InvalidStockCsvException extends RuntimeException
{
    /**
     * @param  list<string>  $missingColumns
     */
    public static function missingColumns(array $missingColumns): self
    {
        return new self(
            'The CSV is missing required column(s): '.implode(', ', $missingColumns).'.'
        );
    }

    public static function unreadable(string $path): self
    {
        return new self("The CSV file could not be opened for reading: {$path}.");
    }

    public static function empty(): self
    {
        return new self('The CSV file is empty or has no header row.');
    }
}
