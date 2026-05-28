<?php

declare(strict_types=1);

namespace DigitalTunnel\JeelPay\DTOs;

use DigitalTunnel\JeelPay\Enums\CheckoutStatus;
use DigitalTunnel\JeelPay\Enums\CheckoutType;
use JsonException;

final readonly class WebhookPayload
{
    /**
     * @param  array<string, mixed>  $metadata
     * @param  array<string, mixed>  $raw
     */
    public function __construct(
        public string $checkoutId,
        public ?CheckoutStatus $status,
        public string $rawStatus,
        public ?CheckoutType $type,
        public string $rawType,
        public ?string $referenceId,
        public array $metadata,
        public string $rawBody,
        public array $raw,
    ) {}

    /**
     * @param  array<string, mixed>  $raw
     */
    public static function fromArray(array $raw, string $rawBody = ''): self
    {
        $rawStatus = (string) ($raw['status'] ?? '');
        $rawType = (string) ($raw['checkout_type'] ?? '');

        return new self(
            checkoutId: (string) ($raw['checkout_id'] ?? ''),
            status: CheckoutStatus::tryFrom($rawStatus),
            rawStatus: $rawStatus,
            type: CheckoutType::tryFrom($rawType),
            rawType: $rawType,
            referenceId: isset($raw['reference_id']) ? (string) $raw['reference_id'] : null,
            metadata: is_array($raw['metadata'] ?? null) ? $raw['metadata'] : [],
            rawBody: $rawBody,
            raw: $raw,
        );
    }

    /**
     * Parse a raw JSON webhook body into a WebhookPayload, preserving the raw bytes.
     *
     * @throws JsonException
     */
    public static function fromRawBody(string $rawBody): self
    {
        /** @var array<string, mixed> $decoded */
        $decoded = json_decode($rawBody, true, flags: JSON_THROW_ON_ERROR);

        return self::fromArray($decoded, $rawBody);
    }
}
