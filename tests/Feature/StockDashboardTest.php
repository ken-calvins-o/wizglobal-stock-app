<?php

use App\Models\StockPerformance;
use App\Models\User;

const STOCK_DASHBOARD_URL = '/admin/stock-dashboard';

it('redirects guests to login', function () {
    $this->get(STOCK_DASHBOARD_URL)->assertRedirect();
});

it('loads for an authenticated user', function () {
    $this->actingAs(User::factory()->create());

    $this->get(STOCK_DASHBOARD_URL)
        ->assertOk()
        ->assertSee('Stock Performance');
});

it('shows the empty state when there is no data', function () {
    $this->actingAs(User::factory()->create());

    $this->get(STOCK_DASHBOARD_URL)->assertSee('No stock prices yet');
});

it('renders the performance breakdown once data exists', function () {
    StockPerformance::factory()->create([
        'stock' => 'Safaricom',
        'first_price' => 20,
        'last_price' => 25,
        'absolute_change' => 5,
        'percentage_gain' => 25,
    ]);

    $this->actingAs(User::factory()->create());

    $this->get(STOCK_DASHBOARD_URL)
        ->assertOk()
        ->assertDontSee('No stock prices yet')
        ->assertSee('Safaricom');
});
