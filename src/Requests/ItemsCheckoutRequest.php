<?php

declare(strict_types=1);

namespace DigitalTunnel\JeelPay\Requests;

use DigitalTunnel\JeelPay\ValueObjects\Buyer;
use DigitalTunnel\JeelPay\ValueObjects\Item;
use DigitalTunnel\JeelPay\ValueObjects\Urls;
use InvalidArgumentException;

final class ItemsCheckoutRequest
{
    private ?Buyer $buyer = null;

    /** @var array<int, Item> */
    private array $items = [];

    private ?Urls $urls = null;

    private ?string $referenceId = null;

    /** @var array<string, scalar> */
    private array $metadata = [];

    public static function make(): self
    {
        return new self;
    }

    public function buyer(Buyer $buyer): self
    {
        $clone = clone $this;
        $clone->buyer = $buyer;

        return $clone;
    }

    public function addItem(Item $item): self
    {
        $clone = clone $this;
        $clone->items[] = $item;

        return $clone;
    }

    /**
     * @param  array<int, Item>  $items
     */
    public function items(array $items): self
    {
        foreach ($items as $item) {
            if (! $item instanceof Item) {
                throw new InvalidArgumentException('All entries must be Item instances.');
            }
        }

        $clone = clone $this;
        $clone->items = array_values($items);

        return $clone;
    }

    public function urls(Urls $urls): self
    {
        $clone = clone $this;
        $clone->urls = $urls;

        return $clone;
    }

    public function redirectUrls(string $redirectUrl, string $notificationUrl): self
    {
        return $this->urls(Urls::make($redirectUrl, $notificationUrl));
    }

    public function referenceId(?string $referenceId): self
    {
        $clone = clone $this;
        $clone->referenceId = $referenceId;

        return $clone;
    }

    /**
     * @param  array<string, scalar>  $metadata
     */
    public function metadata(array $metadata): self
    {
        $clone = clone $this;
        $clone->metadata = $metadata;

        return $clone;
    }

    public function with(string $key, mixed $value): self
    {
        $clone = clone $this;
        $clone->metadata[$key] = $value;

        return $clone;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        if ($this->buyer === null) {
            throw new InvalidArgumentException('Buyer is required.');
        }

        if ($this->items === []) {
            throw new InvalidArgumentException('At least one item is required.');
        }

        if ($this->urls === null) {
            throw new InvalidArgumentException('redirect_url + notification_url are required.');
        }

        $data = [
            'buyer' => $this->buyer->toArray(),
            'items' => array_map(fn (Item $i) => $i->toArray(), $this->items),
            'urls' => $this->urls->toArray(),
        ];

        if ($this->referenceId !== null && $this->referenceId !== '') {
            $data['reference_id'] = $this->referenceId;
        }

        if ($this->metadata !== []) {
            $data['metadata'] = $this->metadata;
        }

        return $data;
    }
}
