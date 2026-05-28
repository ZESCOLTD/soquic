<?php

/*
|--------------------------------------------------------------------------
| Oracle connections (yajra/laravel-oci8)
|--------------------------------------------------------------------------
|
| Connections declared here are merged into config('database.connections')
| by the Yajra\Oci8\Oci8ServiceProvider.
|
| Only `oracle_phris` is used by this app today (employee self-registration
| against the company HRIS view). The generic `oracle` slot is left as a
| placeholder for future Oracle data sources.
|
*/

return [

    'oracle' => [
        'driver'         => 'oracle',
        'tns'            => env('DB_ORACLE_TNS', ''),
        'host'           => env('DB_ORACLE_HOST', ''),
        'port'           => env('DB_ORACLE_PORT', ''),
        'service_name'   => env('DB_ORACLE_SERVICE_NAME', ''),
        'database'       => env('DB_ORACLE_DATABASE', ''),
        'username'       => env('DB_ORACLE_USERNAME', ''),
        'password'       => env('DB_ORACLE_PASSWORD', ''),
        'charset'        => env('DB_ORACLE_CHARSET', 'AL32UTF8'),
        'prefix'         => env('DB_ORACLE_PREFIX', ''),
        'prefix_schema'  => env('DB_ORACLE_SCHEMA_PREFIX', ''),
        'edition'        => env('DB_ORACLE_EDITION', 'ora$base'),
        'server_version' => env('DB_ORACLE_SERVER_VERSION', '11g'),
        'load_balance'   => env('DB_LOAD_BALANCE', 'yes'),
        'dynamic'        => [],
    ],

    // Company HRIS view (read-only). Used by App\Services\PhrisVerificationService.
    'oracle_phris' => [
        'driver'         => 'oracle',
        'tns'            => env('PHRIS_DB_TNS', ''),
        'host'           => env('PHRIS_DB_HOST', ''),
        'port'           => env('PHRIS_DB_PORT', '1521'),
        'service_name'   => env('PHRIS_DB_SERVICE_NAME', ''),
        'database'       => env('PHRIS_DB_DATABASE', ''),
        'username'       => env('PHRIS_DB_USERNAME', ''),
        'password'       => env('PHRIS_DB_PASSWORD', ''),
        'charset'        => env('PHRIS_DB_CHARSET', 'AL32UTF8'),
        'prefix'         => env('PHRIS_DB_PREFIX', ''),
        'prefix_schema'  => env('PHRIS_DB_SCHEMA_PREFIX', ''),
        'edition'        => env('PHRIS_DB_EDITION', 'ora$base'),
        'server_version' => env('PHRIS_DB_SERVER_VERSION', '11g'),
        'load_balance'   => env('PHRIS_DB_LOAD_BALANCE', 'yes'),
        'dynamic'        => [],
    ],

];
