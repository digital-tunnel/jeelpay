<?php

declare(strict_types=1);

namespace DigitalTunnel\JeelPay\DTOs;

/**
 * One JeelPay educational year, e.g. {id: <uuid>, gregorian: "2025-2026", hijri: "1447-1448", active: true}.
 *
 * `name` is a derived label, picking the gregorian span when present, falling back to hijri,
 * and finally to whatever JeelPay sends as `name`. Use `id` (UUID) when sending to JeelPay.
 */
final readonly class EducationalYear
{
    /**
     * @param  array<string, mixed>  $raw
     */
    public function __construct(
        public string $id,
        public ?string $name,
        public ?string $gregorian,
        public ?string $hijri,
        public bool $active,
        public array $raw,
    ) {}

    /**
     * @param  array<string, mixed>  $raw
     */
    public static function fromArray(array $raw): self
    {
        $gregorian = isset($raw['gregorian']) ? (string) $raw['gregorian'] : null;
        $hijri = isset($raw['hijri']) ? (string) $raw['hijri'] : null;
        $name = isset($raw['name']) ? (string) $raw['name'] : ($gregorian ?? $hijri);

        return new self(
            id: (string) ($raw['id'] ?? ''),
            name: $name,
            gregorian: $gregorian,
            hijri: $hijri,
            active: (bool) ($raw['active'] ?? true),
            raw: $raw,
        );
    }
}
