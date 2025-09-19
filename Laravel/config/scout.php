<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Search Driver
    |--------------------------------------------------------------------------
    |
    | This option controls the default Scout driver that will be used. Set
    | the SCOUT_DRIVER environment variable to choose a supported driver.
    | If you don't have an external search service, you can use the "database"
    | driver for local full‑text search.
    |
    */
    'driver' => env('SCOUT_DRIVER', 'database'),

    /*
    |--------------------------------------------------------------------------
    | Queue Data Sync
    |--------------------------------------------------------------------------
    |
    | You may choose to queue the indexing operations so that your application
    | is not slowed down by performing them synchronously.  The Scout
    | documentation recommends enabling the queue option and running a queue
    | worker for improved response times【267521674456785†L318-L362】.
    |
    */
    'queue' => env('SCOUT_QUEUE', 'scout'),

    /*
    |--------------------------------------------------------------------------
    | Search Index Prefix
    |--------------------------------------------------------------------------
    |
    | If you are sharing the search index across multiple applications you can
    | specify an index prefix to differentiate the indices.
    |
    */
    'prefix' => env('SCOUT_PREFIX', ''),

    /*
    |--------------------------------------------------------------------------
    | Database Driver Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration options for the database driver.
    |
    */
    'database' => [
        'model' => null,
        'queue' => false,
    ],

    /*
    |--------------------------------------------------------------------------
    | Additional Engine Configurations
    |--------------------------------------------------------------------------
    |
    | Here you may define additional engine specific configuration options.
    |
    */
    'algolia' => [
        'id'     => env('ALGOLIA_APP_ID', ''),
        'secret' => env('ALGOLIA_SECRET', ''),
    ],
];
