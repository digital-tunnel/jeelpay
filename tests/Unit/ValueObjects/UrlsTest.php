<?php

declare(strict_types=1);

use DigitalTunnel\JeelPay\ValueObjects\Urls;

it('builds with two HTTPS URLs and serialises snake_case keys', function () {
    $urls = Urls::make('https://app.test/return', 'https://app.test/webhook');

    expect($urls->toArray())->toBe([
        'redirect_url' => 'https://app.test/return',
        'notification_url' => 'https://app.test/webhook',
    ]);
});

it('rejects a redirect_url that is not absolute', function () {
    Urls::make('/return', 'https://app.test/webhook');
})->throws(InvalidArgumentException::class, 'redirect_url must be a valid absolute URL');

it('rejects an http:// redirect_url with the local-dev hint', function () {
    Urls::make('http://api.test/return', 'https://app.test/webhook');
})->throws(InvalidArgumentException::class, 'redirect_url must use https://');

it('rejects an http:// notification_url with the local-dev hint', function () {
    Urls::make('https://app.test/return', 'http://api.test/webhook');
})->throws(InvalidArgumentException::class, 'notification_url must use https://');

it('is case-insensitive on the scheme check', function () {
    $urls = Urls::make('HTTPS://app.test/return', 'https://app.test/webhook');

    expect($urls->redirectUrl)->toBe('HTTPS://app.test/return');
});
