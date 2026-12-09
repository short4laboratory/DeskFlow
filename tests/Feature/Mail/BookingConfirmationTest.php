<?php

use App\Enums\BookingStatus;
use App\Exceptions\SlotUnavailableException;
use App\Filament\Resources\Bookings\Pages\CreateBooking;
use App\Jobs\SendBookingConfirmation;
use App\Mail\BookingConfirmed;
use App\Models\Booking;
use App\Models\Space;
use App\Models\User;
use App\Services\BookingCalendar;
use App\Services\BookingService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-07 09:15'));
    $this->member = User::factory()->create(['name' => 'Jordan Lee', 'email' => 'jordan@example.com']);
    $this->space = Space::factory()->create([
        'name' => 'Boardroom Alpha',
        'hourly_rate_cents' => 4500,
        'opens_at' => '08:00:00',
        'closes_at' => '20:00:00',
    ]);
    $this->book = fn (int $from, int $to) => app(BookingService::class)->book(
        $this->member,
        $this->space,
        CarbonImmutable::parse('2026-12-08')->setTime($from, 0),
        CarbonImmutable::parse('2026-12-08')->setTime($to, 0),
    );
});

describe('queueing', function () {
    it('queues a confirmation when a booking is made', function () {
        Queue::fake();

        $booking = ($this->book)(10, 12);

        Queue::assertPushed(SendBookingConfirmation::class, fn (SendBookingConfirmation $job) => $job->booking->is($booking));
    });

    it('queues nothing when the booking fails', function () {
        ($this->book)(10, 12);
        Queue::fake();

        expect(fn () => ($this->book)(11, 13))->toThrow(SlotUnavailableException::class);

        Queue::assertNothingPushed();
    });

    it('queues a confirmation for bookings made in the admin panel', function () {
        Queue::fake();
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(CreateBooking::class)
            ->fillForm([
                'user_id' => $this->member->id,
                'space_id' => $this->space->id,
                'date' => '2026-12-08',
                'start_hour' => 10,
                'hours' => 1,
            ])
            ->call('create');

        Queue::assertPushed(SendBookingConfirmation::class, 1);
    });

    it('actually emails the member when a booking is made on the site', function () {
        // Tests run the queue synchronously, so this exercises the whole path: request →
        // BookingService → job dispatched after commit → mail.
        Mail::fake();

        $this->actingAs($this->member)->post("/spaces/{$this->space->id}/bookings", [
            'starts_at' => '2026-12-08T10:00:00+00:00',
            'ends_at' => '2026-12-08T11:00:00+00:00',
        ]);

        Mail::assertSent(BookingConfirmed::class, fn (BookingConfirmed $mail) => $mail->hasTo('jordan@example.com'));
    });
});

describe('the job', function () {
    it('emails the member', function () {
        Queue::fake();
        $booking = ($this->book)(10, 12);
        Mail::fake();

        (new SendBookingConfirmation($booking))->handle();

        Mail::assertSent(BookingConfirmed::class, fn (BookingConfirmed $mail) => $mail->hasTo('jordan@example.com')
            && $mail->booking->is($booking));
    });

    it('skips the email if the booking was cancelled while waiting in the queue', function () {
        Queue::fake();
        $booking = ($this->book)(10, 12);
        $booking->update(['status' => BookingStatus::Cancelled]);
        Mail::fake();

        (new SendBookingConfirmation($booking))->handle();

        Mail::assertNothingSent();
    });

    it('retries a failed send with backoff and gives up after three attempts', function () {
        $job = new SendBookingConfirmation(Booking::factory()->create());

        expect($job->tries)->toBe(3)
            ->and($job->backoff)->toBe([10, 60])
            ->and($job->deleteWhenMissingModels)->toBeTrue();
    });
});

describe('the email', function () {
    it('summarises the booking', function () {
        Queue::fake();
        $booking = ($this->book)(10, 12);

        (new BookingConfirmed($booking))
            ->assertHasSubject('Booking confirmed: Boardroom Alpha, Tue 8 Dec, 10:00–12:00')
            ->assertSeeInHtml('Jordan Lee')
            ->assertSeeInHtml('Boardroom Alpha')
            ->assertSeeInText('Tuesday 8 December 2026')
            ->assertSeeInText('10:00–12:00 UTC (2 hours)')
            ->assertSeeInText($booking->reference_code)
            ->assertSeeInText('$90.00')
            ->assertSeeInHtml(route('bookings.index'))
            ->assertSeeInText('up to 2 hours before the start time');
    });

    it('attaches the booking as a calendar file', function () {
        Queue::fake();
        $booking = ($this->book)(10, 12);
        $calendar = app(BookingCalendar::class);

        (new BookingConfirmed($booking))->assertHasAttachedData(
            $calendar->toIcs($booking),
            $calendar->filename($booking),
            ['mime' => 'text/calendar; charset=utf-8; method=PUBLISH'],
        );
    });
});
