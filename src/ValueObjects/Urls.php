<?php

declare(strict_types=1);

namespace DigitalTunnel\JeelPay\ValueObjects;

use InvalidArgumentException;

final readonly class Urls
{
    public function __construct(
        public string $redirectUrl,
        public string $notificationUrl,
    ) {
        $this->assertHttpsUrl($redirectUrl, 'redirect_url');
        $this->assertHttpsUrl($notificationUrl, 'notification_url');
    }

    /**
     * JeelPay rejects non-HTTPS URLs server-side with a terse "urls.<field>" message.
     * Failing fast here turns that into an actionable error — and the hint about Herd
     * Share / ngrok matches the local-dev workflow contributors actually use.
     */
    private function assertHttpsUrl(string $url, string $field): void
    {
        if ($url === '' || ! filter_var($url, FILTER_VALIDATE_URL)) {
            throw new InvalidArgumentException("{$field} must be a valid absolute URL.");
        }

        if (! str_starts_with(strtolower($url), 'https://')) {
            throw new InvalidArgumentException(
                "{$field} must use https:// — JeelPay rejects http URLs. "
                .'For local dev expose Herd via `herd share` or ngrok and use the public https URL.',
            );
        }
    }

    public static function make(string $redirectUrl, string $notificationUrl): self
    {
        return new self($redirectUrl, $notificationUrl);
    }

    /**
     * @return array<string, string>
     */
    public function toArray(): array
    {
        return [
            'redirect_url' => $this->redirectUrl,
            'notification_url' => $this->notificationUrl,
        ];
    }
}
