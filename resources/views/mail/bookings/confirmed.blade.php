<x-mail::message>
# You're booked in, {{ $booking->user->name }}

Your booking of **{{ $booking->space->name }}** is confirmed.

<x-mail::panel>
**{{ $booking->starts_at->format('l j F Y') }}**<br>
{{ $booking->starts_at->format('H:i') }}–{{ $booking->ends_at->format('H:i') }} {{ $booking->starts_at->format('T') }} ({{ $hours }} {{ Str::plural('hour', $hours) }})<br>
Reference: **{{ $booking->reference_code }}**<br>
Total: **{{ $total }}**
</x-mail::panel>

The attached calendar file adds the booking to Google Calendar, Outlook or Apple Calendar.

<x-mail::button :url="$bookingsUrl">
View my bookings
</x-mail::button>

Plans changed? You can cancel from **My bookings** up to {{ $cutoffHours }} hours before the start time.

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
