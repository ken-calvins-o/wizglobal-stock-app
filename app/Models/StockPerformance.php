<?php

namespace App\Models;

use Database\Factories\StockPerformanceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Precomputed performance summary for a single stock over the imported period.
 *
 * This is a derived read-model rebuilt from {@see StockPrice} on import; it is
 * never edited directly.
 */
class StockPerformance extends Model
{
    /** @use HasFactory<StockPerformanceFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'stock',
        'first_price',
        'last_price',
        'absolute_change',
        'percentage_gain',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'first_price' => 'float',
            'last_price' => 'float',
            'absolute_change' => 'float',
            'percentage_gain' => 'float',
        ];
    }
}
