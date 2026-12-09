<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Models\Booking;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Config;

/**
 * Builds an iCalendar (.ics, RFC 5545) file for a booking, for the confirmation email and the
 * "Add to calendar" download.
 *
 * - Times are written in UTC ("…Z"), so calendar apps show them in the viewer's own timezone
 *   without the file needing a VTIMEZONE block.
 * - The UID is derived from the reference code, so importing the file again (e.g. after a
 *   cancellation) updates the same event instead of creating a duplicate.
 */
final class BookingCalendar
{
    private const LINE_LIMIT_OCTETS = 75;

    public function toIcs(Booking $booking): string
    {
        $booking->loadMissing('space');
        $cancelled = $booking->status === BookingStatus::Cancelled;

        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//DeskFlow//Bookings//EN',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'BEGIN:VEVENT',
            'UID:'.$this->uid($booking),
            'DTSTAMP:'.$this->utc(CarbonImmutable::now()),
            'DTSTART:'.$this->utc($booking->starts_at),
            'DTEND:'.$this->utc($booking->ends_at),
            'SUMMARY:'.$this->text("{$booking->space->name} ({$this->appName()})"),
            'LOCATION:'.$this->text($booking->space->name),
            'DESCRIPTION:'.$this->text(implode("\n", [
                "Booking reference: {$booking->reference_code}",
                'Manage your bookings: '.route('bookings.index'),
            ])),
            'URL:'.route('bookings.index'),
            'STATUS:'.($cancelled ? 'CANCELLED' : 'CONFIRMED'),
            // Bump the revision when cancelled so calendar apps replace the earlier version.
            'SEQUENCE:'.($cancelled ? 1 : 0),
            'END:VEVENT',
            'END:VCALENDAR',
        ];

        return implode("\r\n", array_map($this->fold(...), $lines))."\r\n";
    }

    public function filename(Booking $booking): string
    {
        return 'deskflow-'.strtolower($booking->reference_code).'.ics';
    }

    private function uid(Booking $booking): string
    {
        $host = parse_url(Config::string('app.url'), PHP_URL_HOST) ?: 'deskflow';

        return strtolower($booking->reference_code).'@'.$host;
    }

    private function utc(CarbonImmutable $time): string
    {
        return $time->utc()->format('Ymd\THis\Z');
    }

    /**
     * Escape a TEXT value: backslashes, semicolons and commas are escaped, newlines become "\n".
     */
    private function text(string $value): string
    {
        return str_replace(
            ['\\', ';', ',', "\r\n", "\n"],
            ['\\\\', '\;', '\,', '\n', '\n'],
            $value,
        );
    }

    /**
     * Fold lines longer than 75 octets: continuation lines start with a single space. mb_strcut
     * never splits a multi-byte UTF-8 character across two lines.
     */
    private function fold(string $line): string
    {
        $parts = [];
        $limit = self::LINE_LIMIT_OCTETS;

        while (strlen($line) > $limit) {
            $chunk = mb_strcut($line, 0, $limit, 'UTF-8');
            $parts[] = $chunk;
            $line = substr($line, strlen($chunk));
            $limit = self::LINE_LIMIT_OCTETS - 1; // the leading space counts towards the limit
        }

        $parts[] = $line;

        return implode("\r\n ", $parts);
    }

    private function appName(): string
    {
        return Config::string('app.name');
    }
}
