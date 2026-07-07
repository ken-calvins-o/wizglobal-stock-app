<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

it('seeds a working reviewer login', function () {
    $this->seed();

    $user = User::where('email', 'reviewer@example.com')->first();

    expect($user)->not->toBeNull()
        ->and(Hash::check('password', $user->password))->toBeTrue();
});

it('can be seeded more than once without duplicating the user', function () {
    $this->seed();
    $this->seed();

    expect(User::where('email', 'reviewer@example.com')->count())->toBe(1);
});
