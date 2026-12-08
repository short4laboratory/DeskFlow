<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->user = User::factory()->create(['email' => 'sam@example.com']);
});

it('shows the login page with demo buttons', function () {
    $this->get('/login')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('auth/login')
            ->where('demoLogin', true));
});

it('logs in with valid credentials', function () {
    $this->post('/login', ['email' => 'sam@example.com', 'password' => 'password'])
        ->assertRedirect(route('spaces.index'));

    $this->assertAuthenticatedAs($this->user);
});

it('rejects a wrong password', function () {
    $this->post('/login', ['email' => 'sam@example.com', 'password' => 'wrong'])
        ->assertSessionHasErrors(['email' => __('auth.failed')]);

    $this->assertGuest();
});

it('locks the account out for a minute after 5 failed attempts', function () {
    foreach (range(1, 5) as $attempt) {
        $this->post('/login', ['email' => 'sam@example.com', 'password' => 'wrong']);
    }

    // Even the right password is refused while locked out.
    $this->post('/login', ['email' => 'sam@example.com', 'password' => 'password'])
        ->assertSessionHasErrors('email');

    $this->assertGuest();
    expect(session('errors')->first('email'))->toContain('Too many login attempts');
});

it('returns to the page the member came from after logging in', function () {
    $this->get('/login?redirect='.urlencode('/spaces/huddle-room?date=2026-12-08'));

    $this->post('/login', ['email' => 'sam@example.com', 'password' => 'password'])
        ->assertRedirect('/spaces/huddle-room?date=2026-12-08');
});

it('ignores redirect targets on other sites', function (string $target) {
    $this->get('/login?redirect='.urlencode($target));

    $this->post('/login', ['email' => 'sam@example.com', 'password' => 'password'])
        ->assertRedirect(route('spaces.index'));
})->with([
    'absolute URL' => ['https://evil.example/phish'],
    'protocol-relative URL' => ['//evil.example/phish'],
    'backslash trick' => ['/\\evil.example/phish'],
]);

it('sends logged-in users away from the login page', function () {
    $this->actingAs($this->user)->get('/login')->assertRedirect(route('spaces.index'));
});

it('logs out', function () {
    $this->actingAs($this->user)->post('/logout')->assertRedirect(route('spaces.index'));

    $this->assertGuest();
});

it('shares only the fields the UI needs about the user', function () {
    $this->actingAs($this->user)
        ->get('/')
        ->assertInertia(fn (Assert $page) => $page->where('auth.user', [
            'id' => $this->user->id,
            'name' => $this->user->name,
            'email' => 'sam@example.com',
            'role' => 'member',
        ]));
});
