<?php

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\UserSeeder;

it('logs straight into the seeded demo account and lands on its home', function (string $role, string $email, string $home) {
    $this->seed(UserSeeder::class);

    $this->post("/demo-login/{$role}")->assertRedirect($home);

    $this->assertAuthenticatedAs(User::where('email', $email)->sole());
    expect(auth()->user()->role)->toBe(UserRole::from($role));
})->with([
    'member → catalog' => ['member', 'member@deskflow.test', '/'],
    'admin → admin panel' => ['admin', 'admin@deskflow.test', '/admin'],
]);

it('returns to the page the visitor came from', function () {
    $this->seed(UserSeeder::class);
    $this->get('/login?redirect=/bookings');

    $this->post('/demo-login/member')->assertRedirect('/bookings');
});

it('404s for unknown roles', function () {
    $this->post('/demo-login/superuser')->assertNotFound();
});

it('can be switched off', function () {
    $this->seed(UserSeeder::class);
    config(['deskflow.demo_login' => false]);

    $this->post('/demo-login/admin')->assertNotFound();
    $this->assertGuest();
});

it('explains when the demo accounts have not been seeded', function () {
    $this->from('/login')
        ->post('/demo-login/member')
        ->assertRedirect('/login')
        ->assertSessionHasErrors('demo');

    $this->assertGuest();
});
