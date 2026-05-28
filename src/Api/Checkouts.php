<?php

declare(strict_types=1);

namespace DigitalTunnel\JeelPay\Api;

use DigitalTunnel\JeelPay\DTOs\CheckoutResult;
use DigitalTunnel\JeelPay\DTOs\CheckoutStatusResult;
use DigitalTunnel\JeelPay\Enums\CheckoutType;
use DigitalTunnel\JeelPay\Exceptions\JeelPayException;
use DigitalTunnel\JeelPay\JeelPayClient;
use DigitalTunnel\JeelPay\Models\JeelPayCheckout;
use DigitalTunnel\JeelPay\Requests\ItemsCheckoutRequest;
use DigitalTunnel\JeelPay\Requests\SchoolingCheckoutRequest;
use Illuminate\Support\Str;

class Checkouts
{
    public function __construct(
        protected readonly JeelPayClient $client,
    ) {}

    /**
     * Create an Items checkout (universities, courses, training centers).
     *
     * @param  ItemsCheckoutRequest|array<string, mixed>  $request
     * @param  string|null  $idempotencyKey  Auto-generated UUID v4 if null. Reuse the same key on retries.
     */
    public function createItems(
        ItemsCheckoutRequest|array $request,
        ?string $idempotencyKey = null,
    ): CheckoutResult {
        return $this->create($request, CheckoutType::Items, $idempotencyKey);
    }

    /**
     * Create a Schooling checkout (K-12 schools).
     *
     * @param  SchoolingCheckoutRequest|array<string, mixed>  $request
     */
    public function createSchooling(
        SchoolingCheckoutRequest|array $request,
        ?string $idempotencyKey = null,
    ): CheckoutResult {
        return $this->create($request, CheckoutType::Schooling, $idempotencyKey);
    }

    /**
     * Fetch the current status of a checkout.
     */
    public function find(string $checkoutId): CheckoutStatusResult
    {
        $response = $this->client->get("v3/checkout/{$checkoutId}");

        $result = CheckoutStatusResult::fromArray($response['body'], $response['txId']);

        $this->persistStatus($result);

        return $result;
    }

    /**
     * @param  ItemsCheckoutRequest|SchoolingCheckoutRequest|array<string, mixed>  $request
     */
    protected function create(
        ItemsCheckoutRequest|SchoolingCheckoutRequest|array $request,
        CheckoutType $type,
        ?string $idempotencyKey,
    ): CheckoutResult {
        $body = $this->bodyFor($request, $type);
        $body = $this->applyDefaultUrls($body);

        $idempotencyKey ??= (string) Str::uuid();

        $this->persistPending($body, $type, $idempotencyKey);

        $response = $this->client->post(
            $type->endpoint(),
            $body,
            ['Idempotency-Key' => $idempotencyKey],
        );

        $result = CheckoutResult::fromArray(
            $response['body'],
            $type,
            $idempotencyKey,
            $response['txId'],
        );

        $this->persistCreated($result, $body);

        return $result;
    }

    /**
     * @param  ItemsCheckoutRequest|SchoolingCheckoutRequest|array<string, mixed>  $request
     * @return array<string, mixed>
     */
    private function bodyFor(ItemsCheckoutRequest|SchoolingCheckoutRequest|array $request, CheckoutType $type): array
    {
        if (is_array($request)) {
            return $request;
        }

        if ($type === CheckoutType::Items && ! $request instanceof ItemsCheckoutRequest) {
            throw new JeelPayException('Items checkout requires an ItemsCheckoutRequest builder.');
        }

        if ($type === CheckoutType::Schooling && ! $request instanceof SchoolingCheckoutRequest) {
            throw new JeelPayException('Schooling checkout requires a SchoolingCheckoutRequest builder.');
        }

        return $request->toArray();
    }

    /**
     * @param  array<string, mixed>  $body
     * @return array<string, mixed>
     */
    private function applyDefaultUrls(array $body): array
    {
        $config = $this->client->config()['urls'] ?? [];
        $body['urls'] ??= [];

        if (empty($body['urls']['redirect_url']) && ! empty($config['redirect_url'])) {
            $body['urls']['redirect_url'] = (string) $config['redirect_url'];
        }

        if (empty($body['urls']['notification_url']) && ! empty($config['notification_url'])) {
            $body['urls']['notification_url'] = (string) $config['notification_url'];
        }

        return $body;
    }

    /**
     * @param  array<string, mixed>  $body
     */
    protected function persistPending(array $body, CheckoutType $type, string $idempotencyKey): void
    {
        if (! $this->persistenceEnabled()) {
            return;
        }

        /** @var class-string<JeelPayCheckout>|null $class */
        $class = $this->modelClass();

        if ($class === null) {
            return;
        }

        $class::query()->updateOrCreate(
            ['idempotency_key' => $idempotencyKey],
            [
                'checkout_type' => $type->value,
                'status' => 'PENDING',
                'reference_id' => $body['reference_id'] ?? null,
                'metadata' => $body['metadata'] ?? null,
                'request_payload' => $body,
            ],
        );
    }

    /**
     * @param  array<string, mixed>  $body
     */
    protected function persistCreated(CheckoutResult $result, array $body): void
    {
        if (! $this->persistenceEnabled()) {
            return;
        }

        /** @var class-string<JeelPayCheckout>|null $class */
        $class = $this->modelClass();

        if ($class === null) {
            return;
        }

        $class::query()->updateOrCreate(
            ['idempotency_key' => $result->idempotencyKey],
            [
                'checkout_id' => $result->checkoutId,
                'checkout_type' => $result->type->value,
                'status' => 'PENDING',
                'reference_id' => $result->referenceId,
                'redirect_url' => $result->redirectUrl,
                'tx_id' => $result->txId,
                'metadata' => $result->metadata,
                'request_payload' => $body,
                'response_payload' => $result->raw,
            ],
        );
    }

    protected function persistStatus(CheckoutStatusResult $status): void
    {
        if (! $this->persistenceEnabled()) {
            return;
        }

        /** @var class-string<JeelPayCheckout>|null $class */
        $class = $this->modelClass();

        if ($class === null) {
            return;
        }

        $row = $class::query()->where('checkout_id', $status->checkoutId)->first();

        if ($row === null) {
            $class::query()->create([
                'checkout_id' => $status->checkoutId,
                'checkout_type' => $status->rawType ?: 'ITEMS',
                'status' => $status->rawStatus,
                'reference_id' => $status->referenceId,
                'tx_id' => $status->txId,
                'metadata' => $status->metadata,
                'response_payload' => $status->raw,
            ]);

            return;
        }

        $row->forceFill([
            'status' => $status->rawStatus,
            'tx_id' => $status->txId ?? $row->getAttribute('tx_id'),
            'metadata' => $status->metadata !== [] ? $status->metadata : $row->getAttribute('metadata'),
            'response_payload' => $status->raw,
        ])->save();
    }

    private function persistenceEnabled(): bool
    {
        return (bool) ($this->client->config()['persistence']['checkouts']['enabled'] ?? false);
    }

    private function modelClass(): ?string
    {
        $class = $this->client->config()['persistence']['checkouts']['model'] ?? null;

        if (! is_string($class) || ! class_exists($class)) {
            return null;
        }

        return $class;
    }
}
