<?php

declare(strict_types=1);

use DigitalTunnel\JeelPay\Events\CheckoutExpired;
use DigitalTunnel\JeelPay\Events\CheckoutPending;
use DigitalTunnel\JeelPay\Events\CheckoutRejected;
use DigitalTunnel\JeelPay\Events\CheckoutSucceeded;
use DigitalTunnel\JeelPay\Events\WebhookReceived;
use DigitalTunnel\JeelPay\Models\JeelPayCheckout;
use DigitalTunnel\JeelPay\Models\JeelPayWebhookEvent;
use DigitalTunnel\JeelPay\Testing\JeelPayFake;
use Illuminate\Support\Facades\Event;
use Illuminate\Testing\TestResponse;

function postJeelWebhook($body, $headers): TestResponse
{
    return test()->call(
        method: 'POST',
        uri: '/webhooks/jeelpay',
        server: test()->transformHeadersToServerVars($headers),
        content: $body,
    );
}

it('dispatches the typed event matching the status, plus the catch-all WebhookReceived', function () {
    Event::fake([CheckoutSucceeded::class, WebhookReceived::class]);

    $signed = JeelPayFake::signedWebhook(
        secret: config('jeelpay.client_secret'),
        checkoutId: 'chk_paid',
        status: 'SUCCEEDED',
    );

    postJeelWebhook($signed['body'], $signed['headers'])->assertNoContent();

    Event::assertDispatched(WebhookReceived::class, 1);
    Event::assertDispatched(CheckoutSucceeded::class, function (CheckoutSucceeded $event): bool {
        return $event->payload->checkoutId === 'chk_paid';
    });
});

it('routes each status to its typed event', function () {
    Event::fake([CheckoutPending::class, CheckoutRejected::class, CheckoutExpired::class, CheckoutSucceeded::class]);

    $secret = config('jeelpay.client_secret');

    foreach (['PENDING', 'SUCCEEDED', 'REJECTED', 'EXPIRED'] as $status) {
        $signed = JeelPayFake::signedWebhook(
            secret: $secret,
            checkoutId: 'chk_'.$status,
            status: $status,
        );
        postJeelWebhook($signed['body'], $signed['headers'])->assertNoContent();
    }

    Event::assertDispatched(CheckoutPending::class, 1);
    Event::assertDispatched(CheckoutSucceeded::class, 1);
    Event::assertDispatched(CheckoutRejected::class, 1);
    Event::assertDispatched(CheckoutExpired::class, 1);
});

it('logs incoming webhooks to jeelpay_webhook_events when persistence is on', function () {
    $signed = JeelPayFake::signedWebhook(secret: config('jeelpay.client_secret'), checkoutId: 'chk_log');

    postJeelWebhook($signed['body'], $signed['headers'])->assertNoContent();

    $row = JeelPayWebhookEvent::query()->forCheckout('chk_log')->first();
    expect($row)->not->toBeNull();
    expect($row->status)->toBe('SUCCEEDED');
    expect($row->isProcessed())->toBeTrue();
});

it('de-duplicates exact replays via the body fingerprint', function () {
    Event::fake([CheckoutSucceeded::class]);

    $signed = JeelPayFake::signedWebhook(secret: config('jeelpay.client_secret'), checkoutId: 'chk_dup');

    postJeelWebhook($signed['body'], $signed['headers'])->assertNoContent();
    postJeelWebhook($signed['body'], $signed['headers'])->assertNoContent();

    Event::assertDispatched(CheckoutSucceeded::class, 1);
    expect(JeelPayWebhookEvent::query()->count())->toBe(1);
});

it('mirrors checkouts when persistence.checkouts is enabled', function () {
    $signed = JeelPayFake::signedWebhook(
        secret: config('jeelpay.client_secret'),
        checkoutId: 'chk_mirror',
        status: 'SUCCEEDED',
        checkoutType: 'SCHOOLING',
        referenceId: 'enr_99',
    );

    postJeelWebhook($signed['body'], $signed['headers'])->assertNoContent();

    $row = JeelPayCheckout::query()->where('checkout_id', 'chk_mirror')->first();
    expect($row)->not->toBeNull();
    expect($row->status)->toBe('SUCCEEDED');
    expect($row->checkout_type)->toBe('SCHOOLING');
});
