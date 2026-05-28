<?php

declare(strict_types=1);

namespace DigitalTunnel\JeelPay;

use DigitalTunnel\JeelPay\Auth\AccessTokenManager;
use DigitalTunnel\JeelPay\Enums\ErrorCode;
use DigitalTunnel\JeelPay\Exceptions\ApiException;
use DigitalTunnel\JeelPay\Exceptions\AuthenticationException;
use DigitalTunnel\JeelPay\Exceptions\ConnectionException;
use DigitalTunnel\JeelPay\Exceptions\IdempotencyConflictException;
use DigitalTunnel\JeelPay\Exceptions\JeelPayException;
use DigitalTunnel\JeelPay\Exceptions\NotFoundException;
use DigitalTunnel\JeelPay\Exceptions\ServerException;
use DigitalTunnel\JeelPay\Exceptions\ValidationException;
use Illuminate\Http\Client\ConnectionException as HttpConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class JeelPayClient
{
    /**
     * @param  array<string, mixed>  $config
     */
    public function __construct(
        private readonly array $config,
        private readonly AccessTokenManager $tokens,
    ) {}

    public function tokens(): AccessTokenManager
    {
        return $this->tokens;
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array{body: array<string, mixed>, txId: ?string, status: int}
     */
    public function get(string $path, array $query = [], bool $authenticated = true): array
    {
        return $this->send('GET', $path, $query, [], $authenticated);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, string>  $headers
     * @return array{body: array<string, mixed>, txId: ?string, status: int}
     */
    public function post(string $path, array $payload = [], array $headers = [], bool $authenticated = true): array
    {
        return $this->send('POST', $path, $payload, $headers, $authenticated);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, string>  $headers
     * @return array{body: array<string, mixed>, txId: ?string, status: int}
     */
    protected function send(string $method, string $path, array $payload, array $headers, bool $authenticated): array
    {
        $request = $this->request($authenticated, $headers);
        $url = ltrim($path, '/');

        try {
            $response = match (strtoupper($method)) {
                'GET' => $request->get($url, $payload),
                'POST' => $request->post($url, $payload),
                default => throw new JeelPayException("Unsupported HTTP method: {$method}"),
            };
        } catch (HttpConnectionException $e) {
            throw new ConnectionException('Could not reach JeelPay API: '.$e->getMessage(), previous: $e);
        }

        return $this->handle($response);
    }

    /**
     * @return array{body: array<string, mixed>, txId: ?string, status: int}
     */
    protected function handle(Response $response): array
    {
        $txId = $response->header('tx_id') ?: null;

        if ($response->successful()) {
            $body = $response->json();

            return [
                'body' => is_array($body) ? $body : [],
                'txId' => $txId,
                'status' => $response->status(),
            ];
        }

        $body = $response->json();
        $body = is_array($body) ? $body : [];
        $errors = is_array($body['errors'] ?? null) ? $body['errors'] : [];

        $message = $this->extractMessage($body, $errors) ?? ($response->reason() ?: 'JeelPay API error');
        $status = $response->status();
        $firstId = is_array($errors[0] ?? null) ? (string) ($errors[0]['id'] ?? '') : '';

        throw match (true) {
            $firstId === ErrorCode::IdempotencyConflict->value => new IdempotencyConflictException($message, $status, $txId, $body, $errors),
            $status === 401 => new AuthenticationException($message, $status, $txId, $body, $errors),
            $status === 404 => new NotFoundException($message, $status, $txId, $body, $errors),
            // Any 4xx with structured errors is a validation failure. Some Spring deployments
            // return non-standard codes (e.g. 412, 415) for what are functionally validation
            // errors — surfacing them all uniformly lets callers catch ValidationException once.
            $status >= 400 && $status < 500 && $errors !== [] => new ValidationException($message, $status, $txId, $body, $errors),
            $status === 400 || $status === 422 => new ValidationException($message, $status, $txId, $body, $errors),
            $status >= 500 => new ServerException($message, $status, $txId, $body, $errors),
            default => new ApiException($message, $status, $txId, $body, $errors),
        };
    }

    /**
     * Build a useful exception message by combining the structured fields JeelPay returns.
     *
     * JeelPay errors look like `{id, message, description}` where `message` is often a
     * field path ("urls.notificationUrl") and `description` is the human reason. Reading
     * only `message` produced cryptic exceptions, so we combine both — and fall back to
     * top-level Spring envelope keys (`message`, `error`) when `errors` is missing.
     *
     * @param  array<string, mixed>  $body
     * @param  array<int, array<string, mixed>>  $errors
     */
    private function extractMessage(array $body, array $errors): ?string
    {
        $first = $errors[0] ?? null;

        if (is_array($first)) {
            $field = trim((string) ($first['message'] ?? ''));
            $reason = trim((string) ($first['description'] ?? ''));

            if ($field !== '' && $reason !== '' && $field !== $reason) {
                return "{$field}: {$reason}";
            }

            if ($reason !== '') {
                return $reason;
            }

            if ($field !== '') {
                return $field;
            }
        }

        foreach (['message', 'error', 'title'] as $key) {
            if (isset($body[$key]) && is_string($body[$key]) && trim($body[$key]) !== '') {
                return $body[$key];
            }
        }

        return null;
    }

    /**
     * @param  array<string, string>  $headers
     */
    protected function request(bool $authenticated, array $headers = []): PendingRequest
    {
        $request = Http::baseUrl(rtrim($this->apiBaseUrl(), '/').'/')
            ->acceptJson()
            ->asJson()
            ->timeout((int) ($this->config['http']['timeout'] ?? 30));

        if ($authenticated) {
            $request->withToken($this->tokens->token()->accessToken);
        }

        $retries = (int) ($this->config['http']['retry']['times'] ?? 0);

        if ($retries > 0) {
            $sleep = (int) ($this->config['http']['retry']['sleep_ms'] ?? 200);
            $request->retry($retries, $sleep);
        }

        if ($headers !== []) {
            $request = $request->withHeaders($headers);
        }

        return $request;
    }

    public function apiBaseUrl(): string
    {
        $env = $this->config['environment'] ?? 'sandbox';

        return (string) ($this->config['base_urls'][$env]['api'] ?? 'https://api.sandbox.jeel.co');
    }

    /**
     * @return array<string, mixed>
     */
    public function config(): array
    {
        return $this->config;
    }
}
