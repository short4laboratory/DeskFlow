<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test case
|--------------------------------------------------------------------------
|
| Feature tests boot the full Laravel app on a fresh in-memory SQLite database per test.
| Unit tests (tests/Unit) are plain PHP: enums, value objects and architecture rules.
|
| Most feature tests freeze the clock at Monday 2026-12-07 09:15 (UTC) with travelTo(), so that
| "past", "upcoming" and the 2-hour cancellation cutoff behave the same on every run.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');
