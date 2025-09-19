<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'ses' => [
        'key'    => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel'              => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],
    'onlyfans' => [
        'base_url'    => env('ONLYFANS_BASE_URL', 'https://onlyfans.com'),
        'local_proxy' => env('ONLYFANS_LOCAL_PROXY', 'http://localhost:8080'),
        'proxies'     => [
            // Residential proxies for better success rate
            'http://proxy1.example.com:8080',
            'http://proxy2.example.com:8080',
            'http://proxy3.example.com:8080',
            // Add more proxies here for rotation
            // Or load from environment:
            ...(env('ONLYFANS_PROXIES') ? explode(',', env('ONLYFANS_PROXIES')) : []),
        ],
        'request_delay_min' => env('ONLYFANS_DELAY_MIN', 1000), // milliseconds
        'request_delay_max' => env('ONLYFANS_DELAY_MAX', 3000), // milliseconds

        // Session authentication (from RoundProxies article)
        'session_cookie'   => env('ONLYFANS_SESSION_COOKIE', '7l485ohm815mno6i0ishh1mfqv'),
        'auth_id_cookie'   => env('ONLYFANS_AUTH_ID_COOKIE', '524033700'),
        'auth_hash_cookie' => env('ONLYFANS_AUTH_HASH_COOKIE'),
        'auth_uniq_id'     => env('ONLYFANS_AUTH_UNIQ_ID'),
        'auth_uniq_cookie' => env('ONLYFANS_AUTH_UNIQ_COOKIE'),
        'x_bc_token'       => env('ONLYFANS_X_BC_TOKEN', 'bf32e7c2f6cfe56db84210357d620e5dba475f35'),
        'app_token'        => env('ONLYFANS_APP_TOKEN', '33d57ade8c02dbc5a333db99ff9ae26a'),

        // Additional cookies from real request
        'fp_cookie'        => env('ONLYFANS_FP_COOKIE', 'bf32e7c2f6cfe56db84210357d620e5dba475f35'),
        'lang_cookie'      => env('ONLYFANS_LANG_COOKIE', 'es'),
        'csrf_cookie'      => env('ONLYFANS_CSRF_COOKIE', 'Coh7kHEWebfbd658133b1f0b795e23f94f829b80'),
        'cookies_accepted' => env('ONLYFANS_COOKIES_ACCEPTED', 'essential'),
        'cfuvid_cookie'    => env('ONLYFANS_CFUVID_COOKIE', 'bBHB53lpmRe29cTCE4Wpco.p.ZYDJ914f75ohBacyD8-1758205599881-0.0.1.1-604800000'),
        'cf_bm_cookie'     => env('ONLYFANS_CF_BM_COOKIE', '3LgXGMGkYisYcoYoMBG7qwm3OpR50SKaHtTaFdlrcdg-1758215187-1.0.1.1-jJ3dCjtyAuhRqYAqR79yOHJSSvhiD97LvNp8bwMnXFKF5QtfL2OItGHb8RbOOAW1Pu5td_xw5Ky6lPBOzpVWIVjfx6MdSx7Xl_Nxio4cNGg'),

        // Additional headers from real request
        'sign_token'     => env('ONLYFANS_SIGN_TOKEN', '47565:744a857548354911542ed0e2e3023cc286a3627d:965:68caa4a2'),
        'time_token'     => env('ONLYFANS_TIME_TOKEN', '1758215202061'),
        'x_hash_token'   => env('ONLYFANS_X_HASH_TOKEN', 'vz2H+Nz0JXcFXzBMOq/h6BcFIEJrizo/5/g='),
        'x_of_rev_token' => env('ONLYFANS_X_OF_REV_TOKEN', '202509171207-b9467a3382'),

        // Residential proxies (from RoundProxies article)
        'residential_proxy'   => env('ONLYFANS_RESIDENTIAL_PROXY'),
        'residential_proxies' => env('ONLYFANS_RESIDENTIAL_PROXIES') ? explode(',', env('ONLYFANS_RESIDENTIAL_PROXIES')) : [],
    ],

];
