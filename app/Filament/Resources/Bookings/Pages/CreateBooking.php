<?php

namespace App\Filament\Resources\Bookings\Pages;

use App\Exceptions\BookingException;
use App\Filament\Resources\Bookings\BookingResource;
use App\Models\Booking;
use App\Models\Space;
use App\Models\User;
use App\Services\BookingService;
use Carbon\CarbonImmutable;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Filament\Support\Exceptions\Halt;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

class CreateBooking extends CreateRecord
{
    protected static string $resource = BookingResource::class;

    /**
     * Book through BookingService rather than a plain insert, so admin bookings get the same
     * row lock, overlap check and opening-hours rules as bookings made on the member site.
     *
     * @param  array{user_id: int|string, space_id: int|string, date: string, start_hour: int|string, hours: int|string}  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $space = Space::findOrFail($data['space_id']);
        $user = User::findOrFail($data['user_id']);

        Gate::authorize('create', [Booking::class, $space]);

        $startsAt = CarbonImmutable::parse($data['date'])->setTime((int) $data['start_hour'], 0);

        try {
            return app(BookingService::class)->book($user, $space, $startsAt, $startsAt->addHours((int) $data['hours']));
        } catch (BookingException $exception) {
            Notification::make()
                ->danger()
                ->title('Booking not created')
                ->body($exception->getMessage())
                ->persistent()
                ->send();

            throw new Halt;
        }
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        /** @var Booking $booking */
        $booking = $this->getRecord();

        return "Booking {$booking->reference_code} created";
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}
