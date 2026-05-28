<?php

declare(strict_types=1);

namespace DigitalTunnel\JeelPay\Enums;

enum ErrorCode: string
{
    case ValidationError = 'VALIDATION_ERROR';
    case IdempotencyConflict = 'IDEMPOTENCY-001';
}
