<?php

use App\Models\Booking;
use App\Models\User;

beforeEach(function () {
    $this->member = User::factory()->create();
    $this->booking = Booking::factory()->for($this->member)->create(['reference_code' => 'DF-XYZ789']);
});

it('lets members download their booking as an .ics file', function () {
    $response = $this->actingAs($this->member)
        ->get("/bookings/{$this->booking->id}/ics")
        ->assertOk()
        ->assertHeader('Content-Type', 'text/calendar; charset=utf-8')
        ->assertDownload('deskflow-df-xyz789.ics');

    expect($response->getContent())->toStartWith('BEGIN:VCALENDAR')->toContain('DF-XYZ789');
});

it('lets admins download any booking', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->get("/bookings/{$this->booking->id}/ics")
        ->assertOk();
});

it("hides other members' bookings", function () {
    $this->actingAs(User::factory()->create())
        ->get("/bookings/{$this->booking->id}/ics")
        ->assertNotFound();
});

it('requires login', function () {
    $this->get("/bookings/{$this->booking->id}/ics")->assertRedirect(route('login'));
});
