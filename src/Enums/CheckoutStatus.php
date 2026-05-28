<?php

declare(strict_types=1);

namespace DigitalTunnel\JeelPay\Enums;

enum CheckoutStatus: string
{
    case Pending = 'PENDING';
    case Succeeded = 'SUCCEEDED';
    case Rejected = 'REJECTED';
    case Expired = 'EXPIRED';

    public function isTerminal(): bool
    {
        return match ($this) {
            self::Succeeded, self::Rejected, self::Expired => true,
            self::Pending => false,
        };
    }

    public function isPaid(): bool
    {
        return $this === self::Succeeded;
    }
}
