<?php

declare(strict_types=1);

namespace DigitalTunnel\JeelPay\Enums;

/**
 * Refund (plan withdrawal) lifecycle states as returned by JeelPay.
 *
 * @see https://docs.jeel.co/refund
 */
enum RefundStatus: string
{
    /** Under review — not yet eligible for immediate processing. */
    case Pending = 'PENDING';

    /** The refund has been successfully processed and completed. */
    case Done = 'DONE';

    /** The refund request was rejected. */
    case Rejected = 'REJECTED';

    /**
     * Whether the refund has reached a final state (no further changes expected).
     */
    public function isTerminal(): bool
    {
        return $this !== self::Pending;
    }

    /**
     * Whether the refund completed successfully.
     */
    public function isDone(): bool
    {
        return $this === self::Done;
    }

    /**
     * Whether the refund was rejected.
     */
    public function isRejected(): bool
    {
        return $this === self::Rejected;
    }
}
