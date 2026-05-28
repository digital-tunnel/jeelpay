<?php

declare(strict_types=1);

use DigitalTunnel\JeelPay\Models\JeelPayCheckout;
use DigitalTunnel\JeelPay\Models\JeelPayRefund;
use DigitalTunnel\JeelPay\Models\JeelPayWebhookEvent;

return [
    /*
    |--------------------------------------------------------------------------
    | Environment
    |--------------------------------------------------------------------------
    |
    | Selects between JeelPay's sandbox and production endpoints. Override
    | base_urls.api / base_urls.auth below to point at a custom URL (e.g. a
    | local proxy) without changing the environment value.
    |
    | Supported: "sandbox", "production"
    |
    */
    'environment' => env('JEELPAY_ENV', 'sandbox'),

    /*
    |--------------------------------------------------------------------------
    | OAuth Client Credentials
    |--------------------------------------------------------------------------
    |
    | Client id / secret issued by JeelPay. Both are required to mint access
    | tokens via OAuth 2.1 client_credentials. The same client_secret is also
    | used to verify incoming webhook signatures (HMAC-SHA256).
    |
    */
    'client_id' => env('JEELPAY_CLIENT_ID'),
    'client_secret' => env('JEELPAY_CLIENT_SECRET'),

    /*
    |--------------------------------------------------------------------------
    | Base URLs
    |--------------------------------------------------------------------------
    |
    | Defaults are chosen automatically from `environment`. Set the env vars
    | below if you need to override (e.g. a self-hosted proxy or mock).
    |
    */
    'base_urls' => [
        'sandbox' => [
            'api' => env('JEELPAY_API_URL', 'https://api.sandbox.jeel.co'),
            'auth' => env('JEELPAY_AUTH_URL', 'https://auth.sandbox.jeel.co'),
        ],
        'production' => [
            'api' => env('JEELPAY_API_URL', 'https://api.jeel.co'),
            'auth' => env('JEELPAY_AUTH_URL', 'https://auth.jeel.co'),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | HTTP Client Options
    |--------------------------------------------------------------------------
    */
    'http' => [
        'timeout' => (int) env('JEELPAY_TIMEOUT', 30),
        'retry' => [
            'times' => (int) env('JEELPAY_RETRY_TIMES', 0),
            'sleep_ms' => (int) env('JEELPAY_RETRY_SLEEP_MS', 200),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Access Token Cache
    |--------------------------------------------------------------------------
    |
    | The auth endpoint is rate-limited; tokens MUST be cached. This package
    | uses Laravel's Cache facade. `store` may be any registered cache store
    | (`redis`, `database`, `array`, etc.). `key` is the cache entry name.
    | `expiry_buffer` is the number of seconds we subtract from expires_in to
    | refresh slightly before the token expires (avoids edge-of-expiry races).
    |
    */
    'cache' => [
        'store' => env('JEELPAY_CACHE_STORE'), // null = default
        'key' => env('JEELPAY_CACHE_KEY', 'jeelpay.access_token'),
        'expiry_buffer' => (int) env('JEELPAY_TOKEN_REFRESH_BUFFER', 30),
    ],

    /*
    |--------------------------------------------------------------------------
    | Default Redirect / Notification URLs
    |--------------------------------------------------------------------------
    |
    | If set, request builders will fall back to these when no explicit URLs
    | are provided.
    |
    */
    'urls' => [
        'redirect_url' => env('JEELPAY_REDIRECT_URL'),
        'notification_url' => env('JEELPAY_NOTIFICATION_URL'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Incoming Webhook
    |--------------------------------------------------------------------------
    |
    | The package auto-registers a POST route OUTSIDE Laravel's `web`
    | middleware group, so CSRF never applies. Disable by setting
    | `JEELPAY_WEBHOOK_ENABLED=false` and register your own route.
    |
    | Signatures are verified with HMAC-SHA256(client_secret, raw_body),
    | base64-encoded, compared against the `X-Jeel-Signature` header.
    |
    */
    'webhook' => [
        'enabled' => filter_var(env('JEELPAY_WEBHOOK_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
        'path' => env('JEELPAY_WEBHOOK_PATH', 'webhooks/jeelpay'),
        'name' => env('JEELPAY_WEBHOOK_NAME', 'jeelpay.webhook'),
        'signature_header' => 'X-Jeel-Signature',
    ],

    /*
    |--------------------------------------------------------------------------
    | Persistence (opt-in)
    |--------------------------------------------------------------------------
    |
    | The package ships three migrations + models. Each layer can be enabled
    | independently. Enabling `webhook_events.enabled` makes the controller
    | log every webhook (with idempotent de-duplication on `event_id`).
    | Enabling `checkouts.enabled` upserts to `jeelpay_checkouts` on every
    | webhook + checkout fetch. Enabling `refunds.enabled` mirrors refund
    | submission and status into `jeelpay_refunds`.
    |
    | Override `model` values with your own subclasses if you want to extend.
    |
    */
    'persistence' => [
        'webhook_events' => [
            'enabled' => filter_var(env('JEELPAY_LOG_WEBHOOK_EVENTS', true), FILTER_VALIDATE_BOOLEAN),
            'model' => JeelPayWebhookEvent::class,
        ],
        'checkouts' => [
            'enabled' => filter_var(env('JEELPAY_PERSIST_CHECKOUTS', false), FILTER_VALIDATE_BOOLEAN),
            'model' => JeelPayCheckout::class,
        ],
        'refunds' => [
            'enabled' => filter_var(env('JEELPAY_PERSIST_REFUNDS', false), FILTER_VALIDATE_BOOLEAN),
            'model' => JeelPayRefund::class,
        ],
    ],
];
