<?php

namespace App\Http\Controllers;

use App\Enums\BookingStatus;
use App\Http\Requests\StoreBookingRequest;
use App\Http\Resources\BookingResource;
use App\Models\Booking;
use App\Models\Space;
use App\Services\BookingService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class BookingController extends Controller
{
    private const HISTORY_LIMIT = 50;

    public function index(Request $request): Response
    {
        $bookings = $request->user()->bookings()->with('space:id,name,slug');

        $upcoming = (clone $bookings)
            ->where('status', BookingStatus::Confirmed)
            ->where('ends_at', '>', now())
            ->orderBy('starts_at')
            ->get();

        $history = (clone $bookings)
            ->where(fn (Builder $query) => $query
                ->where('status', '!=', BookingStatus::Confirmed)
                ->orWhere('ends_at', '<=', now()))
            ->orderByDesc('starts_at')
            ->orderByDesc('id')
            ->limit(self::HISTORY_LIMIT)
            ->get();

        return Inertia::render('bookings/index', [
            'upcoming' => BookingResource::collection($upcoming),
            'history' => BookingResource::collection($history),
        ]);
    }

    public function store(StoreBookingRequest $request, Space $space, BookingService $bookings): RedirectResponse
    {
        $booking = $bookings->book($request->user(), $space, $request->startsAt(), $request->endsAt());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => sprintf(
                'Booked %s on %s, %s–%s. Your reference is %s.',
                $space->name,
                $booking->starts_at->format('D j M'),
                $booking->starts_at->format('H:i'),
                $booking->ends_at->format('H:i'),
                $booking->reference_code,
            ),
        ]);

        return to_route('bookings.index');
    }

    public function cancel(Booking $booking, BookingService $bookings): RedirectResponse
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
