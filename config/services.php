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

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
        'scheme' => 'https',
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],
    'contpaqi' => [
      'api_key' => env('CONTPAQI_API_KEY'),
    ],
    'facturapi' => [
        'secret_key'      => env('FACTURAPI_SECRET_KEY'),
        'catalog_api_key' => env('FACTURAPI_CATALOG_API_KEY'),
        'sandbox'         => env('FACTURAPI_SANDBOX', true),
    ],
    'facturacion_mail' => [
        'provider' => env('FACTURACION_MAIL_PROVIDER', 'laravel'),
        'mailer' => env('FACTURACION_MAIL_MAILER', 'facturas'),
        'from_address' => env('FACTURACION_MAIL_FROM_ADDRESS', env('MAIL_FROM_ADDRESS')),
        'from_name' => env('FACTURACION_MAIL_FROM_NAME', env('MAIL_FROM_NAME', 'Rivera Construcciones')),
        'microsoft_graph' => [
            'tenant_id' => env('FACTURACION_GRAPH_TENANT_ID'),
            'client_id' => env('FACTURACION_GRAPH_CLIENT_ID'),
            'client_secret' => env('FACTURACION_GRAPH_CLIENT_SECRET'),
            'user' => env('FACTURACION_GRAPH_USER', env('FACTURACION_MAIL_FROM_ADDRESS')),
        ],
    ],
    'mail_followup' => [
        'pilot_enabled' => env('MAIL_FOLLOWUP_PILOT_ENABLED', false),
        'production_enabled' => env('MAIL_FOLLOWUP_PRODUCTION_ENABLED', false),
        'mailbox' => env('MAIL_FOLLOWUP_MAILBOX', 'pilas@riveraco.com.mx'),
        'openai' => [
            'enabled' => env('MAIL_FOLLOWUP_AI_ENABLED', false),
            'key' => env('OPENAI_API_KEY'),
            'model' => env('MAIL_FOLLOWUP_AI_MODEL', 'gpt-4.1-mini'),
        ],
        'microsoft_graph' => [
            'tenant_id' => env('GRAPH_FOLLOWUP_TENANT_ID'),
            'client_id' => env('GRAPH_FOLLOWUP_CLIENT_ID'),
            'client_secret' => env('GRAPH_FOLLOWUP_CLIENT_SECRET'),
        ],
    ],
    'alertas_mail' => [
        'provider' => env('ALERTAS_MAIL_PROVIDER', env('FACTURACION_MAIL_PROVIDER', 'laravel')),
        'mailer' => env('ALERTAS_MAIL_MAILER', env('FACTURACION_MAIL_MAILER', 'facturas')),
        'from_address' => env('ALERTAS_MAIL_FROM_ADDRESS', 'administracion@riveraco.com.mx'),
        'from_name' => env('ALERTAS_MAIL_FROM_NAME', 'Rivera Administracion'),
        'microsoft_graph' => [
            'user' => env('ALERTAS_GRAPH_USER', env('ALERTAS_MAIL_FROM_ADDRESS', 'administracion@riveraco.com.mx')),
        ],
    ],
    // config/services.php
    'attendance' => [
        'dahua' => [
            'username' => env('ATTENDANCE_DAHUA_USERNAME'),
            'password' => env('ATTENDANCE_DAHUA_PASSWORD'),
            'scheme' => env('ATTENDANCE_DAHUA_SCHEME', 'https'),
            'sdk_path' => env('ATTENDANCE_DAHUA_SDK_PATH'),
            'powershell_path' => env('ATTENDANCE_DAHUA_POWERSHELL_PATH'),
        ],
    ],
'anticaptcha' => [
    'key' => env('ANTI_CAPTCHA_KEY'),
],

'sat_captcha' => [
    // manual: usuario captura captcha; command/local: resolver interno; auto: intenta interno y cae a manual.
    'driver' => env('SAT_CAPTCHA_DRIVER', 'auto'),
    'command' => env('SAT_CAPTCHA_COMMAND'),
    'local_url' => env('SAT_CAPTCHA_LOCAL_URL'),
    'local_initial_wait' => env('SAT_CAPTCHA_LOCAL_INITIAL_WAIT', 1),
    'local_timeout' => env('SAT_CAPTCHA_LOCAL_TIMEOUT', 30),
    'local_sleep_ms' => env('SAT_CAPTCHA_LOCAL_SLEEP_MS', 500),
    'manual_timeout' => env('SAT_CAPTCHA_MANUAL_TIMEOUT', 300),
    'manual_poll_seconds' => env('SAT_CAPTCHA_MANUAL_POLL_SECONDS', 3),
],

];
