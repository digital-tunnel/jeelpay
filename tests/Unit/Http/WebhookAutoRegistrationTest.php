<?php

declare(strict_types=1);

use DigitalTunnel\JeelPay\Http\Controllers\WebhookController;
use DigitalTunnel\JeelPay\Http\Middleware\VerifyWebhookSignature;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Route;

it('auto-registers POST webhooks/jeelpay outside the web group', function () {
    /** @var RoutingRoute|null $route */
    $route = Route::getRoutes()->getByName('jeelpay.webhook');

    expect($route)->not->toBeNull();
    expect($route->uri())->toBe('webhooks/jeelpay');
    expect($route->methods())->toContain('POST');

    $middleware = $route->gatherMiddleware();

    expect($middleware)->toContain(VerifyWebhookSignature::class);
    expect(array_filter($middleware, fn ($m) => str_contains((string) $m, 'VerifyCsrfToken')))->toBe([]);
    expect(in_array('web', $middleware, true))->toBeFalse();

    expect($route->getAction('uses'))->toBe(WebhookController::class.'@__invoke');
});
