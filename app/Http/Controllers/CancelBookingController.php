<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Services\BookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/**
 * Cancelling is its own controller rather than a custom `cancel` method on BookingController,
 * which keeps that controller to the standard resource actions.
 */
class CancelBookingController extends Controller
{
    public function __invoke(Booking $booking, BookingService $bookings): RedirectResponse
    {
        Gate::authorize('cancel', $booking);

        $bookings->cancel($booking);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Booking {$booking->reference_code} has been cancelled.",
        ]);

        return back();
    }
}
