<?php

declare(strict_types=1);

namespace DigitalTunnel\JeelPay\DTOs;

use DigitalTunnel\JeelPay\Enums\CheckoutStatus;
use DigitalTunnel\JeelPay\Enums\CheckoutType;

final readonly class CheckoutStatusResult
{
    /**
     * @param  array<string, mixed>  $metadata
     * @param  array<string, mixed>  $raw
     */
    public function __construct(
        public string $checkoutId,
        public ?CheckoutType $type,
        public string $rawType,
        public ?CheckoutStatus $status,
        public string $rawStatus,
        public ?string $referenceId,
        public ?string $txId,
        public array $metadata,
        public array $raw,
    ) {}

    /**
     * @param  array<string, mixed>  $raw
     */
    public static function fromArray(array $raw, ?string $txId = null): self
    {
        $rawStatus = (string) ($raw['status'] ?? '');
        $rawType = (string) ($raw['checkout_type'] ?? '');

        return new self(
            checkoutId: (string) ($raw['checkout_id'] ?? ''),
            type: CheckoutType::tryFrom($rawType),
            rawType: $rawType,
            status: CheckoutStatus::tryFrom($rawStatus),
            rawStatus: $rawStatus,
            referenceId: isset($raw['reference_id']) ? (string) $raw['reference_id'] : null,
            txId: $txId,
            metadata: is_array($raw['metadata'] ?? null) ? $raw['metadata'] : [],
            raw: $raw,
        );
    }

    public function isPaid(): bool
    {
        return $this->status === CheckoutStatus::Succeeded;
    }

    public function isPending(): bool
    {
        return $this->status === CheckoutStatus::Pending;
    }

    public function isExpired(): bool
    {
        return $this->status === CheckoutStatus::Expired;
    }

    public function isRejected(): bool
    {
        return $this->status === CheckoutStatus::Rejected;
    }
}
