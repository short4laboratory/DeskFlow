<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Services\BookingCalendar;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class BookingCalendarController extends Controller
{
    /**
     * Download a booking as an .ics file ("Add to calendar"). Owners and admins only.
     */
    public function __invoke(Booking $booking, BookingCalendar $calendar): Response
    {
        Gate::authorize('view', $booking);

        return response($calendar->toIcs($booking), 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="'.$calendar->filename($booking).'"',
        ]);
    }
}
