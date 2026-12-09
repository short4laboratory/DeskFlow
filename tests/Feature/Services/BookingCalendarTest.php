<?php

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Space;
use App\Services\BookingCalendar;
use Carbon\CarbonImmutable;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-07 09:15'));
    config(['app.url' => 'https://deskflow.example', 'app.name' => 'DeskFlow']);

    $this->calendar = new BookingCalendar;
    $this->bookingFor = fn (string $spaceName) => Booking::factory()
        ->for(Space::factory()->create(['name' => $spaceName]))
        ->between(CarbonImmutable::parse('2026-12-08 10:00'), CarbonImmutable::parse('2026-12-08 12:00'))
        ->create(['reference_code' => 'DF-ABC123']);
});

/**
 * Undo RFC 5545 line folding.
 */
function unfoldIcs(string $ics): string
{
    return str_replace("\r\n ", '', $ics);
}

it('builds an event in UTC with a stable id', function () {
    $ics = $this->calendar->toIcs(($this->bookingFor)('Boardroom Alpha'));

    expect($ics)
        ->toStartWith("BEGIN:VCALENDAR\r\nVERSION:2.0\r\n")
        ->toEndWith("END:VEVENT\r\nEND:VCALENDAR\r\n")
        ->toContain("UID:df-abc123@deskflow.example\r\n")
        ->toContain("DTSTAMP:20261207T091500Z\r\n")
        ->toContain("DTSTART:20261208T100000Z\r\n")
        ->toContain("DTEND:20261208T120000Z\r\n")
        ->toContain("SUMMARY:Boardroom Alpha (DeskFlow)\r\n")
        ->toContain("STATUS:CONFIRMED\r\nSEQUENCE:0\r\n")
        ->and(unfoldIcs($ics))->toContain('DESCRIPTION:Booking reference: DF-ABC123\nManage your bookings: ');
});

it('only uses CRLF line endings', function () {
    $ics = $this->calendar->toIcs(($this->bookingFor)('Huddle Room'));

    expect(preg_match("/(?<!\r)\n/", $ics))->toBe(0);
});

it('escapes commas, semicolons and backslashes in text', function () {
    $ics = $this->calendar->toIcs(($this->bookingFor)('Studio; North, Annex\\B'));

    expect(unfoldIcs($ics))->toContain('LOCATION:Studio\; North\, Annex\\\\B'."\r\n");
});

it('folds long lines at 75 bytes without splitting characters', function () {
    $name = trim(str_repeat('Café Lounge ', 12));
    $ics = $this->calendar->toIcs(($this->bookingFor)($name));

    foreach (explode("\r\n", $ics) as $line) {
        expect(strlen($line))->toBeLessThanOrEqual(75)
            ->and(mb_check_encoding($line, 'UTF-8'))->toBeTrue();
    }

    expect(unfoldIcs($ics))->toContain("LOCATION:{$name}\r\n");
});

it('marks a cancelled booking as cancelled', function () {
    $booking = ($this->bookingFor)('Huddle Room');
    $booking->update(['status' => BookingStatus::Cancelled]);

    expect($this->calendar->toIcs($booking))->toContain("STATUS:CANCELLED\r\nSEQUENCE:1\r\n");
});

it('names the file after the booking reference', function () {
    expect($this->calendar->filename(($this->bookingFor)('Huddle Room')))->toBe('deskflow-df-abc123.ics');
});
