<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Demo login
    |--------------------------------------------------------------------------
    |
    | One-click "Log in as Member / Admin" buttons for the public demo. They log
    | into the seeded accounts below. Turn this off for a real deployment.
    |
    */

    'demo_login' => (bool) env('DEMO_LOGIN_ENABLED', true),

    'demo_users' => [
        'member' => 'member@deskflow.test',
        'admin' => 'admin@deskflow.test',
    ],

    /*
    |--------------------------------------------------------------------------
    | Cancellation cutoff
    |--------------------------------------------------------------------------
    |
    | Members may cancel a booking up to this many hours before it starts.
    | Admins can cancel any confirmed booking that has not ended yet.
    |
    */

    'cancellation_cutoff_hours' => 2,

];
