<?php

declare(strict_types=1);

namespace DigitalTunnel\JeelPay\DTOs;

use DateTimeImmutable;
use DigitalTunnel\JeelPay\Enums\CheckoutType;

final readonly class CheckoutResult
{
    /**
     * @param  array<string, mixed>  $metadata
     * @param  array<string, mixed>  $raw
     */
    public function __construct(
        public string $checkoutId,
        public string $redirectUrl,
        public CheckoutType $type,
        public ?string $idempotencyKey,
        public ?string $txId,
        public ?string $referenceId,
        public ?DateTimeImmutable $creationDate,
        public array $metadata,
        public array $raw,
    ) {}

    /**
     * @param  array<string, mixed>  $raw
     */
    public static function fromArray(
        array $raw,
        CheckoutType $type,
        ?string $idempotencyKey = null,
        ?string $txId = null,
    ): self {
        $creation = null;

        if (! empty($raw['creation_date']) && is_string($raw['creation_date'])) {
            try {
                $creation = new DateTimeImmutable($raw['creation_date']);
            } catch (\Throwable) {
                $creation = null;
            }
        }

        return new self(
            checkoutId: (string) ($raw['checkout_id'] ?? ''),
            redirectUrl: (string) ($raw['redirect_url'] ?? ''),
            type: $type,
            idempotencyKey: $idempotencyKey,
            txId: $txId,
            referenceId: isset($raw['reference_id']) ? (string) $raw['reference_id'] : null,
            creationDate: $creation,
            metadata: is_array($raw['metadata'] ?? null) ? $raw['metadata'] : [],
            raw: $raw,
        );
    }
}
