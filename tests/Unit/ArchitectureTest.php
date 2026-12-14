<?php

use App\Exceptions\BookingException;
use App\Exceptions\InvalidBookingException;
use App\Exceptions\SlotUnavailableException;
use App\Mail\BookingConfirmed;

arch('no debugging leftovers or legacy PHP functions')
    ->preset()->php();

arch('no insecure functions (md5, eval, shell_exec, ...)')
    ->preset()->security();

arch('Laravel conventions')
    ->preset()->laravel()
    ->ignoring([
        // The preset wants every mailable queued. This one is sent from the SendBookingConfirmation
        // job, which is the queued part; queueing the mailable as well would queue it twice.
        BookingConfirmed::class,
        // Filament's own naming for panel providers (AdminPanelProvider).
        'App\Providers\Filament',
    ]);

arch('services are final classes')
    ->expect('App\Services')
    ->classes()
    ->toBeFinal();

arch('status and role enums are backed by strings (what the database stores)')
    ->expect('App\Enums')
    ->toBeStringBackedEnums();

arch('controllers leave database work to models and services')
    ->expect('App\Http\Controllers')
    ->not->toUse('Illuminate\Support\Facades\DB');

arch('booking rule violations share one base exception (so they render the same way)')
    ->expect([SlotUnavailableException::class, InvalidBookingException::class])
    ->toExtend(BookingException::class);

arch('the domain and member site never depend on the admin panel')
    ->expect(['App\Models', 'App\Services', 'App\Policies', 'App\Http', 'App\Jobs', 'App\Mail'])
    ->not->toUse('App\Filament');
