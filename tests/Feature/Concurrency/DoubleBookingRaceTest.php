<?php

use App\Models\Booking;
use App\Models\Space;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Process\Pool;
use Illuminate\Process\ProcessResult;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;

/*
 * These tests start real, separate PHP processes that all try to book at the same instant, against
 * a shared file-based SQLite database (an in-memory database can't be shared between processes).
 * Single-process tests can't show that BookingService's locking holds under simultaneous requests;
 * these can.
 *
 * Run only these:  php artisan test --group=concurrency
 * Skip them:       php artisan test --exclude-group=concurrency
 */

beforeEach(function () {
    $this->workDir = storage_path('framework/testing/race-'.Str::random(10));
    File::ensureDirectoryExists($this->workDir.'/barrier');

    $this->database = $this->workDir.'/database.sqlite';
    touch($this->database);

    config(['database.connections.race' => [...config('database.connections.sqlite'), 'database' => $this->database]]);
    Artisan::call('migrate', ['--database' => 'race', '--force' => true]);

    $this->space = Space::factory()->connection('race')->create(['opens_at' => '08:00:00', 'closes_at' => '20:00:00']);

    // Child processes don't share the test's frozen clock, so use a real future day.
    $this->at = fn (int $hour): string => CarbonImmutable::tomorrow()->setTime($hour, 0)->toIso8601String();
});

afterEach(function () {
    DB::disconnect('race');
    File::deleteDirectory($this->workDir);
});

/**
 * Start one process per attempt, wait until all are booted and connected, then release them at once.
 *
 * @param  list<array{user: User, space: Space, start: string, end: string}>  $attempts
 * @return Collection<int, array{result: string, reference?: string, message?: string}>
 */
function raceToBook(string $workDir, string $database, array $attempts): Collection
{
    $barrier = $workDir.'/barrier';

    $pool = Process::pool(function (Pool $pool) use ($attempts, $barrier, $database): void {
        foreach ($attempts as $attempt) {
            $pool->path(base_path())
                ->timeout(60)
                ->env([
                    'APP_ENV' => 'testing',
                    'DB_CONNECTION' => 'sqlite',
                    'DB_DATABASE' => $database,
                    'DB_URL' => '',
                    'QUEUE_CONNECTION' => 'sync',
                    'MAIL_MAILER' => 'array',
                ])
                ->command([
                    PHP_BINARY,
                    'tests/Concurrency/attempt-booking.php',
                    $barrier,
                    (string) $attempt['user']->id,
                    (string) $attempt['space']->id,
                    $attempt['start'],
                    $attempt['end'],
                ]);
        }
    })->start();

    $giveUpAt = microtime(true) + 30;

    while (count(glob($barrier.'/ready-*') ?: []) < count($attempts)) {
        if (microtime(true) > $giveUpAt || $pool->running()->isEmpty()) {
            break; // a process failed to start; its error shows up in the results
        }

        usleep(10_000);
    }

    touch($barrier.'/go');

    return $pool->wait()->collect()->values()->map(
        fn (ProcessResult $result): array => json_decode(trim($result->output()), true)
            ?? ['result' => 'error', 'message' => trim($result->errorOutput()."\n".$result->output())],
    );
}

it('lets exactly one of ten simultaneous requests for the same slot through', function () {
    $members = User::factory()->count(10)->connection('race')->create();

    $outcomes = raceToBook($this->workDir, $this->database, $members->map(fn (User $member) => [
        'user' => $member,
        'space' => $this->space,
        'start' => ($this->at)(10),
        'end' => ($this->at)(11),
    ])->all());

    expect($outcomes->where('result', 'error')->pluck('message')->all())->toBe([])
        ->and($outcomes->pluck('result')->countBy()->sortKeys()->all())->toBe(['booked' => 1, 'rejected' => 9])
        ->and(Booking::on('race')->count())->toBe(1);
})->group('concurrency');

it('never confirms two overlapping bookings, whatever order requests land in', function () {
    $ranges = [[9, 11], [10, 12], [11, 13], [12, 14], [9, 10], [10, 11], [13, 14], [11, 12]];
    $members = User::factory()->count(count($ranges))->connection('race')->create();

    $outcomes = raceToBook($this->workDir, $this->database, collect($ranges)->map(fn (array $range, int $i) => [
        'user' => $members[$i],
        'space' => $this->space,
        'start' => ($this->at)($range[0]),
        'end' => ($this->at)($range[1]),
    ])->all());

    $overlappingPairs = DB::connection('race')->table('bookings as a')
        ->join('bookings as b', fn ($join) => $join
            ->on('a.space_id', '=', 'b.space_id')
            ->on('a.id', '<', 'b.id')
            ->on('a.starts_at', '<', 'b.ends_at')
            ->on('a.ends_at', '>', 'b.starts_at'))
        ->count();

    expect($outcomes->where('result', 'error')->pluck('message')->all())->toBe([])
        ->and($outcomes->where('result', 'booked'))->not->toBeEmpty()
        ->and($outcomes->where('result', 'booked')->count())->toBe(Booking::on('race')->count())
        ->and($overlappingPairs)->toBe(0);
})->group('concurrency');

it('books simultaneous requests for different spaces without turning any away', function () {
    $spaces = Space::factory()->count(5)->connection('race')->create(['opens_at' => '08:00:00', 'closes_at' => '20:00:00']);
    $members = User::factory()->count(5)->connection('race')->create();

    $outcomes = raceToBook($this->workDir, $this->database, $spaces->values()->map(fn (Space $space, int $i) => [
        'user' => $members[$i],
        'space' => $space,
        'start' => ($this->at)(10),
        'end' => ($this->at)(11),
    ])->all());

    expect($outcomes->pluck('result')->all())->toBe(array_fill(0, 5, 'booked'))
        ->and(Booking::on('race')->count())->toBe(5);
})->group('concurrency');
