<?php

declare(strict_types=1);

namespace DigitalTunnel\JeelPay\Api;

use DigitalTunnel\JeelPay\DTOs\RefundResult;
use DigitalTunnel\JeelPay\JeelPayClient;
use DigitalTunnel\JeelPay\Models\JeelPayRefund;
use InvalidArgumentException;

class Refunds
{
    public function __construct(
        protected readonly JeelPayClient $client,
    ) {}

    /**
     * Submit a refund (plan withdrawal) for a SUCCEEDED checkout.
     *
     * If the request is eligible it is processed immediately (status DONE),
     * otherwise it remains PENDING for review.
     *
     * @param  string  $installmentRequestId  The checkout id of the SUCCEEDED checkout to refund.
     * @param  float  $amount  The amount to refund (SAR).
     * @param  string  $reason  A human-readable reason for the refund.
     * @param  string|null  $referenceId  Optional business reference echoed back on the response and webhooks.
     *
     * @throws InvalidArgumentException When required arguments are empty/invalid.
     *
     * @see https://docs.jeel.co/api-reference/plan-withdrawals
     */
    public function submit(
        string $installmentRequestId,
        float $amount,
        string $reason,
        ?string $referenceId = null,
    ): RefundResult {
        if (trim($installmentRequestId) === '') {
            throw new InvalidArgumentException('A non-empty installmentRequestId (checkout id) is required to submit a refund.');
        }

        if ($amount <= 0) {
            throw new InvalidArgumentException('Refund amount must be greater than zero.');
        }

        if (trim($reason) === '') {
            throw new InvalidArgumentException('A non-empty refund reason is required.');
        }

        $payload = [
            'installmentRequestId' => $installmentRequestId,
            'amount' => round($amount, 2),
            'reason' => $reason,
        ];

        if ($referenceId !== null && $referenceId !== '') {
            $payload['referenceId'] = $referenceId;
        }

        $response = $this->client->post('v1/refund', $payload);

        $refund = RefundResult::fromArray(
            $response['body'],
            checkoutId: $installmentRequestId,
            txId: $response['txId'],
        );

        $this->persist($refund);

        return $refund;
    }

    /**
     * Fetch the current status of a refund by its withdrawalRequestId.
     *
     * The status endpoint returns only `{status, rejectionReason, referenceId}`,
     * so the refund id is taken from the argument you pass in.
     */
    public function find(string $refundId): RefundResult
    {
        $response = $this->client->get("v1/refund/{$refundId}");

        $refund = RefundResult::fromArray(
            $response['body'],
            txId: $response['txId'],
            fallbackId: $refundId,
        );

        $this->persist($refund);

        return $refund;
    }

    protected function persist(RefundResult $refund): void
    {
        if (! (bool) ($this->client->config()['persistence']['refunds']['enabled'] ?? false)) {
            return;
        }

        /** @var class-string<JeelPayRefund>|null $class */
        $class = $this->client->config()['persistence']['refunds']['model'] ?? null;

        if (! is_string($class) || ! class_exists($class)) {
            return;
        }

        if ($refund->id === '') {
            return;
        }

        $class::query()->updateOrCreate(
            ['refund_id' => $refund->id],
            [
                'checkout_id' => $refund->checkoutId,
                'status' => $refund->rawStatus,
                'rejection_reason' => $refund->rejectionReason,
                'reference_id' => $refund->referenceId,
                'tx_id' => $refund->txId,
                'response_payload' => $refund->raw,
            ],
        );
    }
}
