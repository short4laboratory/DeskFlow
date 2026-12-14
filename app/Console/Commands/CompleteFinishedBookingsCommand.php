<?php

namespace App\Console\Commands;

use App\Enums\BookingStatus;
use App\Models\Booking;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('bookings:complete')]
#[Description('Mark confirmed bookings that have ended as completed')]
class CompleteFinishedBookingsCommand extends Command
{
    public function handle(): int
    {
        $completed = Booking::where('status', BookingStatus::Confirmed)
            ->where('ends_at', '<=', now())
            ->update(['status' => BookingStatus::Completed]);

        $this->components->info("Marked {$completed} finished booking(s) as completed.");

        return self::SUCCESS;
    }
}
