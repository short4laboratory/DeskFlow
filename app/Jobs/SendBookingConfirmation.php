<?php

namespace App\Jobs;

use App\Enums\BookingStatus;
use App\Mail\BookingConfirmed;
use App\Models\Booking;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

/**
 * Emails the member their booking confirmation with an .ics attachment, in the background.
 * Dispatched by BookingService after the booking has been committed.
 */
class SendBookingConfirmation implements ShouldQueue
{
    use Queueable;

    /**
     * Mail servers have bad moments; try a few times with growing gaps before giving up.
     */
    public int $tries = 3;

    /**
     * @var list<int> seconds to wait before the 2nd and 3rd attempts
     */
    public array $backoff = [10, 60];

    /**
     * If the booking (or its member) was deleted before the job ran, there's nothing to send.
     */
    public bool $deleteWhenMissingModels = true;

    public function __construct(public Booking $booking) {}

    public function handle(): void
    {
        // The model is re-fetched when the job runs, so this sees a cancellation that happened
        // while the job was waiting in the queue.
        if ($this->booking->status !== BookingStatus::Confirmed) {
            return;
        }

        Mail::to($this->booking->user)->send(new BookingConfirmed($this->booking));
    }
}
