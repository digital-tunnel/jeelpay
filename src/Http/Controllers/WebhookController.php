<?php

declare(strict_types=1);

namespace DigitalTunnel\JeelPay\Http\Controllers;

use DigitalTunnel\JeelPay\DTOs\WebhookPayload;
use DigitalTunnel\JeelPay\Enums\CheckoutStatus;
use DigitalTunnel\JeelPay\Events\CheckoutExpired;
use DigitalTunnel\JeelPay\Events\CheckoutPending;
use DigitalTunnel\JeelPay\Events\CheckoutRejected;
use DigitalTunnel\JeelPay\Events\CheckoutSucceeded;
use DigitalTunnel\JeelPay\Events\WebhookReceived;
use DigitalTunnel\JeelPay\Models\JeelPayWebhookEvent;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class WebhookController
{
    public function __invoke(Request $request): Response
    {
        $rawBody = (string) $request->attributes->get('jeelpay.raw_body', $request->getContent());

        try {
            $payload = WebhookPayload::fromRawBody($rawBody);
        } catch (\JsonException) {
            abort(400, 'Invalid webhook JSON body.');
        }

        $eventModel = $this->recordEvent($payload, $request);

        if ($eventModel !== null && $this->isAlreadyProcessed($eventModel)) {
            return response()->noContent();
        }

        $this->mirrorCheckout($payload);

        WebhookReceived::dispatch($payload);

        match ($payload->status) {
            CheckoutStatus::Pending => CheckoutPending::dispatch($payload),
            CheckoutStatus::Succeeded => CheckoutSucceeded::dispatch($payload),
            CheckoutStatus::Rejected => CheckoutRejected::dispatch($payload),
            CheckoutStatus::Expired => CheckoutExpired::dispatch($payload),
            null => null, // unknown status — only the catch-all WebhookReceived fires
        };

        if ($eventModel !== null) {
            $this->markProcessed($eventModel);
        }

        return response()->noContent();
    }

    protected function recordEvent(WebhookPayload $payload, Request $request): ?Model
    {
        if (! (bool) config('jeelpay.persistence.webhook_events.enabled', false)) {
            return null;
        }

        $class = config('jeelpay.persistence.webhook_events.model');

        if (! is_string($class) || ! class_exists($class) || ! is_subclass_of($class, Model::class)) {
            return null;
        }

        // JeelPay does not provide an event id, so we de-dup using
        // a hash of (checkout_id + status + raw_body). Identical webhooks
        // (e.g. retries with the same body) collide; status transitions
        // produce a different fingerprint.
        $fingerprint = hash('sha256', $payload->checkoutId.'|'.$payload->rawStatus.'|'.$payload->rawBody);

        /** @var JeelPayWebhookEvent $model */
        $model = $class::firstOrCreate(
            ['fingerprint' => $fingerprint],
            [
                'checkout_id' => $payload->checkoutId,
                'status' => $payload->rawStatus,
                'checkout_type' => $payload->rawType,
                'reference_id' => $payload->referenceId,
                'metadata' => $payload->metadata,
                'payload' => $payload->raw,
                'received_at' => now(),
            ],
        );

        return $model;
    }

    protected function mirrorCheckout(WebhookPayload $payload): void
    {
        if (! (bool) config('jeelpay.persistence.checkouts.enabled', false)) {
            return;
        }

        $class = config('jeelpay.persistence.checkouts.model');

        if (! is_string($class) || ! class_exists($class) || ! is_subclass_of($class, Model::class)) {
            return;
        }

        $row = $class::query()->where('checkout_id', $payload->checkoutId)->first();

        $attributes = [
            'status' => $payload->rawStatus,
            'reference_id' => $payload->referenceId,
            'metadata' => $payload->metadata !== [] ? $payload->metadata : null,
            'response_payload' => $payload->raw,
        ];

        if ($row === null) {
            $class::query()->create(array_merge([
                'checkout_id' => $payload->checkoutId,
                'checkout_type' => $payload->rawType ?: 'ITEMS',
            ], $attributes));

            return;
        }

        $row->forceFill($attributes)->save();
    }

    protected function isAlreadyProcessed(Model $event): bool
    {
        return ! $event->wasRecentlyCreated && $event->getAttribute('processed_at') !== null;
    }

    protected function markProcessed(Model $event): void
    {
        if (method_exists($event, 'markProcessed')) {
            $event->markProcessed();

            return;
        }

        $event->forceFill(['processed_at' => now()])->save();
    }
}
