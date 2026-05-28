<?php

declare(strict_types=1);

namespace DigitalTunnel\JeelPay\Facades;

use DigitalTunnel\JeelPay\Api\Checkouts;
use DigitalTunnel\JeelPay\Api\PublicResources;
use DigitalTunnel\JeelPay\Api\Refunds;
use DigitalTunnel\JeelPay\Auth\AccessTokenManager;
use DigitalTunnel\JeelPay\JeelPayClient;
use Illuminate\Support\Facades\Facade;

/**
 * @method static JeelPayClient client()
 * @method static AccessTokenManager auth()
 * @method static Checkouts checkouts()
 * @method static Refunds refunds()
 * @method static PublicResources public()
 *
 * @see \DigitalTunnel\JeelPay\JeelPay
 */
class JeelPay extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \DigitalTunnel\JeelPay\JeelPay::class;
    }
}
