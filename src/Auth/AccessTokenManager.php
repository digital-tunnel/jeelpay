<?php

declare(strict_types=1);

namespace DigitalTunnel\JeelPay\Auth;

use DigitalTunnel\JeelPay\DTOs\AccessToken;
use DigitalTunnel\JeelPay\Exceptions\AuthenticationException;
use DigitalTunnel\JeelPay\Exceptions\ConnectionException;
use DigitalTunnel\JeelPay\Exceptions\JeelPayException;
use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Http\Client\ConnectionException as HttpConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class AccessTokenManager
{
    /**
     * In-process cache so a single request never re-decodes the cached payload.
     */
    private ?AccessToken $memoised = null;

    /**
     * @param  array<string, mixed>  $config  The full `config('jeelpay')` array.
     */
    public function __construct(
        private readonly array $config,
        private readonly CacheRepository $cache,
    ) {}

    /**
     * Returns a valid Bearer access token, fetching a new one only when the cached
     * token is missing or about to expire.
     */
    public function token(): AccessToken
    {
        $buffer = (int) ($this->config['cache']['expiry_buffer'] ?? 30);

        if ($this->memoised !== null && ! $this->memoised->isExpired($buffer)) {
            return $this->memoised;
        }

        $cached = $this->cache->get($this->cacheKey());

        if (is_array($cached) && isset($cached['access_token'], $cached['expires_at'])) {
            $token = new AccessToken(
                accessToken: (string) $cached['access_token'],
                tokenType: (string) ($cached['token_type'] ?? 'Bearer'),
                expiresAt: (int) $cached['expires_at'],
            );

            if (! $token->isExpired($buffer)) {
                return $this->memoised = $token;
            }
        }

        return $this->memoised = $this->refresh();
    }

    /**
     * Force a refresh — useful after a 401 indicating the token was revoked.
     */
    public function refresh(): AccessToken
    {
        $token = $this->fetchFromAuthEndpoint();

        $ttl = max(1, $token->expiresAt - time());

        $this->cache->put($this->cacheKey(), [
            'access_token' => $token->accessToken,
            'token_type' => $token->tokenType,
            'expires_at' => $token->expiresAt,
        ], $ttl);

        return $this->memoised = $token;
    }

    public function forget(): void
    {
        $this->memoised = null;
        $this->cache->forget($this->cacheKey());
    }

    private function fetchFromAuthEndpoint(): AccessToken
    {
        $clientId = $this->config['client_id'] ?? null;
        $clientSecret = $this->config['client_secret'] ?? null;

        if (! is_string($clientId) || $clientId === '' || ! is_string($clientSecret) || $clientSecret === '') {
            throw new JeelPayException('JEELPAY_CLIENT_ID and JEELPAY_CLIENT_SECRET must be configured.');
        }

        $url = rtrim($this->authBaseUrl(), '/').'/oauth2/token';

        try {
            /** @var Response $response */
            // This request MUST be application/x-www-form-urlencoded (the
            // RFC 6749 default). JeelPay's auth runs on Keycloak
            // (iss: sso.jeel.co), which cannot read credentials out of a
            // multipart body and answers 401 invalid_client. Measured against
            // auth.jeel.co on 2026-08-17: urlencoded → 200, multipart → 401 —
            // even though JeelPay's own integration docs still say multipart.
            // This encoding has flip-flopped twice (1.0.1, 1.0.2); do not
            // change it again on the strength of docs alone — verify with a
            // live token request first.
            $response = Http::asForm()
                ->acceptJson()
                ->timeout((int) ($this->config['http']['timeout'] ?? 30))
                ->post($url, [
                    'client_id' => $clientId,
                    'client_secret' => $clientSecret,
                    'grant_type' => 'client_credentials',
                ]);
        } catch (HttpConnectionException $e) {
            throw new ConnectionException('Could not reach JeelPay auth endpoint: '.$e->getMessage(), previous: $e);
        }

        if (! $response->successful()) {
            $body = $response->json();
            $body = is_array($body) ? $body : [];

            throw new AuthenticationException(
                message: (string) ($body['error_description'] ?? $body['error'] ?? 'JeelPay authentication failed'),
                statusCode: $response->status(),
                txId: $response->header('tx_id') ?: null,
                responseBody: $body,
            );
        }

        $body = $response->json();

        if (! is_array($body) || ! isset($body['access_token'])) {
            throw new AuthenticationException(
                message: 'JeelPay auth response missing access_token',
                statusCode: $response->status(),
                txId: $response->header('tx_id') ?: null,
                responseBody: is_array($body) ? $body : [],
            );
        }

        return AccessToken::fromResponse($body);
    }

    private function authBaseUrl(): string
    {
        $env = $this->config['environment'] ?? 'sandbox';

        return (string) ($this->config['base_urls'][$env]['auth'] ?? 'https://auth.sandbox.jeel.co');
    }

    private function cacheKey(): string
    {
        return (string) ($this->config['cache']['key'] ?? 'jeelpay.access_token');
    }
}
