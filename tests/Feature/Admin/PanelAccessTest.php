<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

it('sends guests to the app login page', function () {
    $this->get('/admin')->assertRedirect('/login');
});

it('keeps members out of the admin panel', function () {
    $this->actingAs(User::factory()->create())->get('/admin')->assertForbidden();
});

it('lets admins into every admin page', function (string $path) {
    $this->actingAs(User::factory()->admin()->create())->get($path)->assertOk();
})->with(['/admin', '/admin/bookings', '/admin/bookings/create', '/admin/spaces', '/admin/spaces/create']);

it('sends admins to the panel after a password login', function () {
    User::factory()->admin()->create(['email' => 'boss@example.com']);

    $this->post('/login', ['email' => 'boss@example.com', 'password' => 'password'])
        ->assertRedirect('/admin');
});

it('returns to the catalog after logging out of the panel', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->post(route('filament.admin.auth.logout'))
        ->assertRedirect(route('spaces.index'));

    $this->assertGuest();
});

it('shows the admin panel link on the member site only to admins', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->get('/')
        ->assertInertia(fn (Assert $page) => $page->where('auth.adminUrl', url('/admin')));

    $this->actingAs(User::factory()->create())
        ->get('/')
        ->assertInertia(fn (Assert $page) => $page->where('auth.adminUrl', null));
});
