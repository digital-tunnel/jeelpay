<?php

declare(strict_types=1);

namespace DigitalTunnel\JeelPay\ValueObjects;

use InvalidArgumentException;

final readonly class Item
{
    public function __construct(
        public string $name,
        public int $quantity,
        public float $totalCost,
        public string $referenceId,
        public ?float $unitPrice = null,
        public ?string $entityId = null,
    ) {
        $this->validate();
    }

    public static function make(
        string $name,
        int $quantity,
        float $totalCost,
        string $referenceId,
        ?float $unitPrice = null,
        ?string $entityId = null,
    ): self {
        return new self($name, $quantity, $totalCost, $referenceId, $unitPrice, $entityId);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $data = [
            'item_name' => $this->name,
            'quantity' => $this->quantity,
            'total_cost' => self::format($this->totalCost),
            'reference_id' => $this->referenceId,
        ];

        if ($this->unitPrice !== null) {
            $data['unit_price'] = self::format($this->unitPrice);
        }

        if ($this->entityId !== null && $this->entityId !== '') {
            $data['entity_id'] = $this->entityId;
        }

        return $data;
    }

    private function validate(): void
    {
        if ($this->name === '' || mb_strlen($this->name) > 50) {
            throw new InvalidArgumentException('Item item_name must be 1-50 characters.');
        }

        if ($this->quantity < 1) {
            throw new InvalidArgumentException('Item quantity must be at least 1.');
        }

        if ($this->totalCost < 0) {
            throw new InvalidArgumentException('Item total_cost must be non-negative.');
        }

        if ($this->unitPrice !== null && $this->unitPrice < 0) {
            throw new InvalidArgumentException('Item unit_price must be non-negative when provided.');
        }
    }

    private static function format(float $amount): float
    {
        return (float) number_format($amount, 2, '.', '');
    }
}
