<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Application Name
    |--------------------------------------------------------------------------
    |
    | This value is the name of your application, which will be used when the
    | framework needs to place the application's name in a notification or
    | other UI elements where an application name needs to be displayed.
    |
    */

    'name' => env('APP_NAME', 'Antropometri Indonesia'),

    /*
    |--------------------------------------------------------------------------
    | Application Environment
    |--------------------------------------------------------------------------
    |
    | This value determines the "environment" your application is currently
    | running in. This may determine how you prefer to configure various
    | services the application utilizes. Set this in your ".env" file.
    |
    */

    'env' => env('APP_ENV', 'production'),

    /*
    |--------------------------------------------------------------------------
    | Application Debug Mode
    |--------------------------------------------------------------------------
    |
    | When your application is in debug mode, detailed error messages with
    | stack traces will be shown on every error that occurs within your
    | application. If disabled, a simple generic error page is shown.
    |
    */

    'debug' => (bool) env('APP_DEBUG', false),

    /*
    |--------------------------------------------------------------------------
    | Application URL
    |--------------------------------------------------------------------------
    |
    | This URL is used by the console to properly generate URLs when using
    | the Artisan command line tool. You should set this to the root of
    | the application so that it's available within Artisan commands.
    |
    */

    'url' => env('APP_URL', 'http://localhost'),

    'mobile_app_link_base' => env('APP_LINK_BASE', 'https://antropometri.samrifa.com'),
    'mobile_deep_link_base' => env('APP_DEEP_LINK_BASE', 'antropometri://app'),
    'mobile_play_store_url' => env(
        'APP_PLAY_STORE_URL',
        'https://play.google.com/store/apps/details?id=com.samrifa.antropometri'
    ),
    'android_package_name' => env('ANDROID_PACKAGE_NAME', 'com.samrifa.antropometri'),
    'android_sha256_cert_fingerprints' => array_filter(array_map(
        'trim',
        explode(',', env('ANDROID_SHA256_CERT_FINGERPRINTS', ''))
    )),
    'latest_version' => env('APP_LATEST_VERSION', '2.2.3'),
    'min_supported_version' => env('APP_MIN_SUPPORTED_VERSION', '2.0.0'),
    'force_update' => filter_var(env('APP_FORCE_UPDATE', false), FILTER_VALIDATE_BOOLEAN),
    'market_url' => env('APP_MARKET_URL', 'market://details?id=com.samrifa.antropometri'),
    'release_notes' => env(
        'APP_RELEASE_NOTES',
        'Pembaruan Antropometri v2.2.3 menambahkan penyangkalan status independen (non-pemerintah) & tautan sumber referensi publik (Permenkes No. 2/2020, kemkes.go.id, WHO), kepatuhan Android 16 (API 36), serta optimasi kecepatan dan keamanan.'
    ),
    'primary_admin_email' => strtolower((string) env('PRIMARY_ADMIN_EMAIL', 'antropometri@samrifa.com')),
    'data_retention_soft_delete_days' => (int) env('DATA_RETENTION_SOFT_DELETE_DAYS', 60),

    /*
    |--------------------------------------------------------------------------
    | Application Timezone
    |--------------------------------------------------------------------------
    |
    | Here you may specify the default timezone for your application, which
    | will be used by the PHP date and date-time functions. The timezone
    | is set to "UTC" by default as it is suitable for most use cases.
    |
    */

    'timezone' => 'UTC',

    /*
    |--------------------------------------------------------------------------
    | Application Locale Configuration
    |--------------------------------------------------------------------------
    |
    | The application locale determines the default locale that will be used
    | by Laravel's translation / localization methods. This option can be
    | set to any locale for which you plan to have translation strings.
    |
    */

    'locale' => env('APP_LOCALE', 'en'),

    'fallback_locale' => env('APP_FALLBACK_LOCALE', 'en'),

    'faker_locale' => env('APP_FAKER_LOCALE', 'en_US'),

    /*
    |--------------------------------------------------------------------------
    | Encryption Key
    |--------------------------------------------------------------------------
    |
    | This key is utilized by Laravel's encryption services and should be set
    | to a random, 32 character string to ensure that all encrypted values
    | are secure. You should do this prior to deploying the application.
    |
    */

    'cipher' => 'AES-256-CBC',

    'key' => env('APP_KEY'),

    'previous_keys' => [
        ...array_filter(
            explode(',', (string) env('APP_PREVIOUS_KEYS', ''))
        ),
    ],

    /*
    |--------------------------------------------------------------------------
    | Maintenance Mode Driver
    |--------------------------------------------------------------------------
    |
    | These configuration options determine the driver used to determine and
    | manage Laravel's "maintenance mode" status. The "cache" driver will
    | allow maintenance mode to be controlled across multiple machines.
    |
    | Supported drivers: "file", "cache"
    |
    */

    'maintenance' => [
        'driver' => env('APP_MAINTENANCE_DRIVER', 'file'),
        'store' => env('APP_MAINTENANCE_STORE', 'database'),
    ],

];
