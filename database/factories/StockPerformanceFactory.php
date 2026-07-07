<?php

namespace Database\Factories;

use App\Models\StockPerformance;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StockPerformance>
 */
class StockPerformanceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $firstPrice = fake()->randomFloat(2, 1, 500);
        $lastPrice = fake()->randomFloat(2, 1, 500);
        $absoluteChange = round($lastPrice - $firstPrice, 2);

        return [
            'stock' => fake()->unique()->company(),
            'first_price' => $firstPrice,
            'last_price' => $lastPrice,
            'absolute_change' => $absoluteChange,
            'percentage_gain' => round($absoluteChange / $firstPrice * 100, 2),
        ];
    }
}
