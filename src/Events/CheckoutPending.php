<?php

declare(strict_types=1);

namespace DigitalTunnel\JeelPay\Events;

use DigitalTunnel\JeelPay\DTOs\WebhookPayload;
use Illuminate\Foundation\Events\Dispatchable;

class CheckoutPending
{
    use Dispatchable;

    public function __construct(
        public readonly WebhookPayload $payload,
    ) {}
}
