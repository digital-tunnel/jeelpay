<?php

declare(strict_types=1);

namespace DigitalTunnel\JeelPay\DTOs;

use DigitalTunnel\JeelPay\Enums\RefundStatus;

/**
 * Result of submitting or fetching a refund (plan withdrawal).
 *
 * Mirrors JeelPay's `ExternalVendorWithdrawalResponseDto` /
 * `ExternalVendorRefundStatusResponseDto`. The refund endpoints use camelCase
 * field names (unlike the snake_case checkout API).
 *
 * @see https://docs.jeel.co/api-reference/plan-withdrawals
 */
final readonly class RefundResult
{
    /**
     * @param  string  $id  The JeelPay withdrawalRequestId (refund id).
     * @param  RefundStatus|null  $status  Parsed status, or null if JeelPay returns an unknown value.
     * @param  string  $rawStatus  The raw status string exactly as returned.
     * @param  string|null  $rejectionReason  Populated when the refund was rejected.
     * @param  string|null  $referenceId  The caller-supplied business reference, echoed back.
     * @param  string|null  $checkoutId  The originating checkout/installmentRequestId, when known locally.
     * @param  string|null  $txId  The `tx_id` response header for support/debugging.
     * @param  array<string, mixed>  $raw  The full decoded response body.
     */
    public function __construct(
        public string $id,
        public ?RefundStatus $status,
        public string $rawStatus,
        public ?string $rejectionReason,
        public ?string $referenceId,
        public ?string $checkoutId,
        public ?string $txId,
        public array $raw,
    ) {}

    /**
     * @param  array<string, mixed>  $raw
     */
    public static function fromArray(
        array $raw,
        ?string $checkoutId = null,
        ?string $txId = null,
        ?string $fallbackId = null,
    ): self {
        $rawStatus = (string) ($raw['status'] ?? '');

        // Submit returns `withdrawalRequestId`; the status endpoint omits it, so callers
        // pass the refund id they already hold via $fallbackId. Older builds used `id`.
        $id = (string) ($raw['withdrawalRequestId'] ?? $raw['id'] ?? $fallbackId ?? '');

        $rejectionReason = isset($raw['rejectionReason']) && $raw['rejectionReason'] !== ''
            ? (string) $raw['rejectionReason']
            : null;

        $referenceId = isset($raw['referenceId']) && $raw['referenceId'] !== ''
            ? (string) $raw['referenceId']
            : null;

        return new self(
            id: $id,
            status: RefundStatus::tryFrom($rawStatus),
            rawStatus: $rawStatus,
            rejectionReason: $rejectionReason,
            referenceId: $referenceId,
            checkoutId: $checkoutId,
            txId: $txId,
            raw: $raw,
        );
    }

    /**
     * Whether the refund completed successfully.
     */
    public function isDone(): bool
    {
        return $this->status?->isDone() ?? false;
    }

    /**
     * Whether the refund was rejected.
     */
    public function isRejected(): bool
    {
        return $this->status?->isRejected() ?? false;
    }
}
