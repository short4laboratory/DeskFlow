<?php

namespace App\Http\Requests;

use App\Models\Booking;
use App\Models\Space;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Gate;

class StoreBookingRequest extends FormRequest
{
    public function authorize(): Response
    {
        /** @var Space $space */
        $space = $this->route('space');

        return Gate::inspect('create', [Booking::class, $space]);
    }

    /**
     * Only the shape is validated here. The booking rules themselves (on the hour, within opening
     * hours, not in the past, free) live in BookingService so every entry point enforces them.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date'],
        ];
    }

    public function startsAt(): CarbonImmutable
    {
        return $this->toAppTime('starts_at');
    }

    public function endsAt(): CarbonImmutable
    {
        return $this->toAppTime('ends_at');
    }

    /**
     * Slots arrive as ISO 8601 strings with an offset; bookings are stored in the app timezone.
     */
    private function toAppTime(string $key): CarbonImmutable
    {
        return CarbonImmutable::parse($this->string($key)->value())
            ->setTimezone(Config::string('app.timezone'));
    }
}
