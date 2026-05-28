<?php

declare(strict_types=1);

namespace DigitalTunnel\JeelPay\Exceptions;

use Throwable;

class ApiException extends JeelPayException
{
    /**
     * @param  array<string, mixed>  $responseBody
     * @param  array<int, array<string, mixed>>  $errors  JeelPay structured errors (id, message, description)
     */
    public function __construct(
        string $message,
        public readonly int $statusCode,
        public readonly ?string $txId = null,
        public readonly array $responseBody = [],
        public readonly array $errors = [],
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, $statusCode, $previous);
    }

    public function statusCode(): int
    {
        return $this->statusCode;
    }

    public function txId(): ?string
    {
        return $this->txId;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function errors(): array
    {
        return $this->errors;
    }

    public function firstErrorId(): ?string
    {
        $first = $this->errors[0] ?? null;

        return is_array($first) && isset($first['id']) ? (string) $first['id'] : null;
    }

    public function firstErrorMessage(): ?string
    {
        $first = $this->errors[0] ?? null;

        return is_array($first) && isset($first['message']) ? (string) $first['message'] : null;
    }

    public function firstErrorDescription(): ?string
    {
        $first = $this->errors[0] ?? null;

        return is_array($first) && isset($first['description']) ? (string) $first['description'] : null;
    }
}
