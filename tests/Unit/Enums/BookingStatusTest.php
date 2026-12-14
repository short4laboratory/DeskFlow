<?php

use App\Enums\BookingStatus;

it('only lets confirmed bookings hold their time slot', function () {
    $blocking = array_values(array_filter(BookingStatus::cases(), fn (BookingStatus $status) => $status->blocksSlot()));

    expect($blocking)->toBe([BookingStatus::Confirmed]);
});

it('counts every booking except cancellations as revenue', function () {
    expect(BookingStatus::revenueEarning())->toBe([BookingStatus::Confirmed, BookingStatus::Completed])
        ->and(BookingStatus::Cancelled->earnsRevenue())->toBeFalse();
});

it('has a label and badge colour for every status', function (BookingStatus $status, string $label, string $color) {
    expect($status->getLabel())->toBe($label)
        ->and($status->label())->toBe($label)
        ->and($status->getColor())->toBe($color);
})->with([
    [BookingStatus::Confirmed, 'Confirmed', 'success'],
    [BookingStatus::Cancelled, 'Cancelled', 'danger'],
    [BookingStatus::Completed, 'Completed', 'gray'],
]);
