<?php

/**
 * One booking attempt, run as its own PHP process by DoubleBookingRaceTest.
 *
 * Usage: php tests/Concurrency/attempt-booking.php <barrier-dir> <user-id> <space-id> <starts-at> <ends-at>
 *
 * The process boots the app and connects to the database first, then reports "ready" and waits for
 * the test to create the "go" file, so that every process calls BookingService::book() at nearly
 * the same moment. It prints one JSON line: {"result": "booked" | "rejected" | "error", ...}.
 */

use App\Exceptions\SlotUnavailableException;
use App\Models\Space;
use App\Models\User;
use App\Services\BookingService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

[, $barrier, $userId, $spaceId, $startsAt, $endsAt] = $argv;

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

// Do all the slow work (booting, queries, connecting) before the starting gun.
$user = User::findOrFail($userId);
$space = Space::findOrFail($spaceId);
$bookings = $app->make(BookingService::class);
DB::connection()->getPdo();

touch("{$barrier}/ready-".getmypid());

$giveUpAt = microtime(true) + 30;

while (! file_exists("{$barrier}/go")) {
    if (microtime(true) > $giveUpAt) {
        fwrite(STDOUT, json_encode(['result' => 'error', 'message' => 'Never received the go signal.']).PHP_EOL);
        exit(1);
    }

    usleep(200);
    clearstatcache();
}

try {
    $booking = $bookings->book($user, $space, CarbonImmutable::parse($startsAt), CarbonImmutable::parse($endsAt));
    $result = ['result' => 'booked', 'reference' => $booking->reference_code];
} catch (SlotUnavailableException) {
    $result = ['result' => 'rejected'];
} catch (Throwable $exception) {
    $result = ['result' => 'error', 'message' => $exception::class.': '.$exception->getMessage()];
}

fwrite(STDOUT, json_encode($result).PHP_EOL);
