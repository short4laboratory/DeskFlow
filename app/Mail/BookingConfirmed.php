<?php

namespace App\Mail;

use App\Models\Booking;
use App\Services\BookingCalendar;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Number;

/**
 * Sent by the SendBookingConfirmation job (which is what gets queued), so this mailable itself
 * is not ShouldQueue.
 */
class BookingConfirmed extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Booking $booking)
    {
        $this->booking->loadMissing(['user', 'space']);
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: sprintf(
                'Booking confirmed: %s, %s–%s',
                $this->booking->space->name,
                $this->booking->starts_at->format('D j M, H:i'),
                $this->booking->ends_at->format('H:i'),
            ),
        );
    }

    public function content(): Content
    {
        $hours = (int) $this->booking->starts_at->diffInHours($this->booking->ends_at);

        return new Content(
            markdown: 'mail.bookings.confirmed',
            with: [
                'hours' => $hours,
                'total' => Number::currency($this->booking->total_amount_cents / 100, 'USD'),
                'bookingsUrl' => route('bookings.index'),
                'cutoffHours' => Config::integer('deskflow.cancellation_cutoff_hours'),
            ],
        );
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        $calendar = app(BookingCalendar::class);

        return [
            Attachment::fromData(fn () => $calendar->toIcs($this->booking), $calendar->filename($this->booking))
                ->withMime('text/calendar; charset=utf-8; method=PUBLISH'),
        ];
    }
}
