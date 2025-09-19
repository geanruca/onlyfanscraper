<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Horizon Defaults
    |--------------------------------------------------------------------------
    |
    | This option controls the default values used by the Horizon supervisors.
    | You may adjust the values below to meet the needs of your application.
    |
    */

    'defaults' => [
        'supervisor-1' => [
            'connection'      => 'database',
            'queue'           => ['default', 'profile_scraper', 'scout'],
            'balance'         => 'auto',
            'maxProcesses'    => 3,
            'balanceMaxShift' => 1,
            'balanceCooldown' => 3,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Horizon Environments
    |--------------------------------------------------------------------------
    |
    | Here you may configure the Horizon workers for each environment. These
    | settings will be used when starting Horizon via the horizon:work
    | Artisan command. For more information on the available options,
    | please consult the official Horizon documentation【474424342014825†L286-L333】.
    |
    */

    'environments' => [
        'production' => [
            'supervisor-1' => [
                'connection'      => env('QUEUE_CONNECTION', 'database'),
                'queue'           => ['default', 'profile_scraper', 'scout'],
                'balance'         => 'auto',
                'maxProcesses'    => 10,
                'balanceMaxShift' => 1,
                'balanceCooldown' => 3,
            ],
        ],

        'local' => [
            'supervisor-1' => [
                'connection'      => 'database',
                'queue'           => ['default', 'profile_scraper', 'scout'],
                'balance'         => 'auto',
                'maxProcesses'    => 3,
                'balanceMaxShift' => 1,
                'balanceCooldown' => 3,
            ],
        ],
    ],
];
