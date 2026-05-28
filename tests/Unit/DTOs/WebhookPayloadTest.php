<?php

declare(strict_types=1);

use DigitalTunnel\JeelPay\DTOs\WebhookPayload;
use DigitalTunnel\JeelPay\Enums\CheckoutStatus;
use DigitalTunnel\JeelPay\Enums\CheckoutType;

it('hydrates a WebhookPayload from the documented body shape', function () {
    $rawBody = json_encode([
        'checkout_id' => 'chk_1',
        'status' => 'SUCCEEDED',
        'checkout_type' => 'ITEMS',
        'reference_id' => 'order_42',
        'metadata' => ['k' => 'v'],
    ]);

    $payload = WebhookPayload::fromRawBody($rawBody);

    expect($payload->checkoutId)->toBe('chk_1');
    expect($payload->status)->toBe(CheckoutStatus::Succeeded);
    expect($payload->type)->toBe(CheckoutType::Items);
    expect($payload->referenceId)->toBe('order_42');
    expect($payload->metadata)->toBe(['k' => 'v']);
    expect($payload->rawBody)->toBe($rawBody);
});

it('falls back gracefully on unknown status/type', function () {
    $payload = WebhookPayload::fromArray([
        'checkout_id' => 'chk_x',
        'status' => 'WIBBLE',
        'checkout_type' => 'WOBBLE',
    ]);

    expect($payload->status)->toBeNull();
    expect($payload->type)->toBeNull();
    expect($payload->rawStatus)->toBe('WIBBLE');
});
