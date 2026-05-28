<?php

declare(strict_types=1);

namespace DigitalTunnel\JeelPay;

use DigitalTunnel\JeelPay\Api\Checkouts;
use DigitalTunnel\JeelPay\Api\PublicResources;
use DigitalTunnel\JeelPay\Api\Refunds;
use DigitalTunnel\JeelPay\Auth\AccessTokenManager;

class JeelPay
{
    private ?Checkouts $checkouts = null;

    private ?Refunds $refunds = null;

    private ?PublicResources $public = null;

    public function __construct(
        private readonly JeelPayClient $client,
    ) {}

    public function client(): JeelPayClient
    {
        return $this->client;
    }

    public function auth(): AccessTokenManager
    {
        return $this->client->tokens();
    }

    public function checkouts(): Checkouts
    {
        return $this->checkouts ??= new Checkouts($this->client);
    }

    public function refunds(): Refunds
    {
        return $this->refunds ??= new Refunds($this->client);
    }

    public function public(): PublicResources
    {
        return $this->public ??= new PublicResources($this->client);
    }
}
