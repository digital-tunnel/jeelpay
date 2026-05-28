<?php

declare(strict_types=1);

namespace DigitalTunnel\JeelPay\Enums;

enum CheckoutType: string
{
    case Items = 'ITEMS';
    case Schooling = 'SCHOOLING';

    public function endpoint(): string
    {
        return match ($this) {
            self::Items => 'v3/checkout',
            self::Schooling => 'v3/checkout/schooling',
        };
    }
}
