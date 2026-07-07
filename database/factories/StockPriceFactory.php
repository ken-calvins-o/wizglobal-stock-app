<?php

namespace Database\Factories;

use App\Models\StockPrice;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StockPrice>
 */
class StockPriceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'stock' => fake()->company(),
            'price' => fake()->randomFloat(2, 1, 500),
            'date' => fake()->dateTimeBetween('-1 month', 'now')->format('Y-m-d'),
        ];
    }

    /**
     * State for a specific stock, price, and date.
     */
    public function forStock(string $stock, float $price, string $date): static
    {
        return $this->state(fn (): array => [
            'stock' => $stock,
            'price' => $price,
            'date' => $date,
        ]);
    }
}
