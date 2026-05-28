<?php

declare(strict_types=1);

namespace DigitalTunnel\JeelPay\DTOs;

final readonly class AccessToken
{
    public function __construct(
        public string $accessToken,
        public string $tokenType,
        public int $expiresAt,
    ) {}

    /**
     * @param  array<string, mixed>  $body
     */
    public static function fromResponse(array $body, ?int $now = null): self
    {
        $now ??= time();
        $expiresIn = (int) ($body['expires_in'] ?? 0);

        return new self(
            accessToken: (string) ($body['access_token'] ?? ''),
            tokenType: (string) ($body['token_type'] ?? 'Bearer'),
            expiresAt: $now + $expiresIn,
        );
    }

    public function authorizationHeader(): string
    {
        return $this->tokenType.' '.$this->accessToken;
    }

    public function isExpired(int $bufferSeconds = 30, ?int $now = null): bool
    {
        return ($now ?? time()) >= ($this->expiresAt - $bufferSeconds);
    }
}
