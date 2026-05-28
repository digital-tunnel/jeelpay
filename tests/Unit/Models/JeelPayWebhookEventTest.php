<?php

declare(strict_types=1);

use DigitalTunnel\JeelPay\Enums\CheckoutStatus;
use DigitalTunnel\JeelPay\Enums\CheckoutType;
use DigitalTunnel\JeelPay\Models\JeelPayWebhookEvent;

it('exposes status/type enums and processed scope', function () {
    $row = JeelPayWebhookEvent::create([
        'fingerprint' => hash('sha256', 'a'),
        'checkout_id' => 'chk_x',
        'status' => 'SUCCEEDED',
        'checkout_type' => 'SCHOOLING',
        'payload' => ['x' => 1],
        'received_at' => now(),
    ]);

    expect($row->statusEnum())->toBe(CheckoutStatus::Succeeded);
    expect($row->typeEnum())->toBe(CheckoutType::Schooling);
    expect($row->isProcessed())->toBeFalse();

    $row->markProcessed();

    expect($row->fresh()->isProcessed())->toBeTrue();
    expect(JeelPayWebhookEvent::processed()->count())->toBe(1);
    expect(JeelPayWebhookEvent::unprocessed()->count())->toBe(0);
});
