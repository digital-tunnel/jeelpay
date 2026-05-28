<?php

declare(strict_types=1);

use DigitalTunnel\JeelPay\Exceptions\InvalidWebhookSignatureException;
use DigitalTunnel\JeelPay\Testing\JeelPayFake;

it('accepts a webhook signed with the configured client_secret', function () {
    $secret = config('jeelpay.client_secret');
    $signed = JeelPayFake::signedWebhook($secret);

    $response = $this->call(
        method: 'POST',
        uri: '/webhooks/jeelpay',
        server: $this->transformHeadersToServerVars($signed['headers']),
        content: $signed['body'],
    );

    $response->assertNoContent();
});

it('rejects a webhook with a tampered body', function () {
    $secret = config('jeelpay.client_secret');
    $signed = JeelPayFake::signedWebhook($secret);

    // Tamper with the body but keep the original signature
    $tampered = str_replace('SUCCEEDED', 'REJECTED', $signed['body']);

    $this->withoutExceptionHandling();

    expect(fn () => $this->call(
        method: 'POST',
        uri: '/webhooks/jeelpay',
        server: $this->transformHeadersToServerVars($signed['headers']),
        content: $tampered,
    ))->toThrow(InvalidWebhookSignatureException::class);
});

it('rejects a webhook signed with the wrong secret', function () {
    $signed = JeelPayFake::signedWebhook('THE-WRONG-SECRET');

    $this->withoutExceptionHandling();

    expect(fn () => $this->call(
        method: 'POST',
        uri: '/webhooks/jeelpay',
        server: $this->transformHeadersToServerVars($signed['headers']),
        content: $signed['body'],
    ))->toThrow(InvalidWebhookSignatureException::class);
});

it('returns 400 when the signature header is missing', function () {
    $signed = JeelPayFake::signedWebhook(config('jeelpay.client_secret'));

    $response = $this->call(
        method: 'POST',
        uri: '/webhooks/jeelpay',
        server: $this->transformHeadersToServerVars(['Content-Type' => 'application/json']),
        content: $signed['body'],
    );

    $response->assertStatus(400);
});

it('returns 500 when the client_secret is not configured', function () {
    config()->set('jeelpay.client_secret', null);

    $signed = JeelPayFake::signedWebhook('whatever');

    $response = $this->call(
        method: 'POST',
        uri: '/webhooks/jeelpay',
        server: $this->transformHeadersToServerVars($signed['headers']),
        content: $signed['body'],
    );

    $response->assertStatus(500);
});
