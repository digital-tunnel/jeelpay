<?php

declare(strict_types=1);

namespace DigitalTunnel\JeelPay\Testing;

use DigitalTunnel\JeelPay\Auth\AccessTokenManager;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Testing\Assert;

class JeelPayFake
{
    /**
     * Register a fake auth response so the token manager doesn't try to hit the
     * sandbox URL during tests. Returns the access token string in case tests
     * want to assert against it.
     */
    public static function fakeAuth(
        string $accessToken = 'fake_jwt_token',
        int $expiresIn = 1991,
        string $authBaseUrl = 'https://auth.sandbox.jeel.co',
    ): string {
        Http::fake([
            trim($authBaseUrl, '/').'/oauth2/token' => Http::response([
                'access_token' => $accessToken,
                'token_type' => 'Bearer',
                'expires_in' => $expiresIn,
            ], 200, ['tx_id' => (string) Str::uuid()]),
        ]);

        // Reset any cached token so the next call goes through the fake.
        App::forgetInstance(AccessTokenManager::class);

        return $accessToken;
    }

    /**
     * Fake a successful Items checkout creation response.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    public static function fakeItemsCheckoutCreated(
        ?string $checkoutId = null,
        ?string $referenceId = 'order_1234',
        ?string $redirectUrl = null,
        array $overrides = [],
        string $apiBaseUrl = 'https://api.sandbox.jeel.co',
        ?string $txId = null,
    ): array {
        $checkoutId ??= (string) Str::uuid();
        $redirectUrl ??= "https://checkout.jeel.co/pay/{$checkoutId}";

        $body = array_replace([
            'checkout_id' => $checkoutId,
            'redirect_url' => $redirectUrl,
            'creation_date' => '2026-04-25T10:30:00Z',
            'reference_id' => $referenceId,
            'metadata' => [],
        ], $overrides);

        Http::fake([
            trim($apiBaseUrl, '/').'/v3/checkout' => Http::response($body, 200, [
                'tx_id' => $txId ?? (string) Str::uuid(),
            ]),
        ]);

        return $body;
    }

    /**
     * Fake a successful Schooling checkout creation response.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    public static function fakeSchoolingCheckoutCreated(
        ?string $checkoutId = null,
        ?string $referenceId = 'enrollment_2026_001',
        ?string $redirectUrl = null,
        array $overrides = [],
        string $apiBaseUrl = 'https://api.sandbox.jeel.co',
        ?string $txId = null,
    ): array {
        $checkoutId ??= (string) Str::uuid();
        $redirectUrl ??= "https://checkout.jeel.co/schooling/{$checkoutId}";

        $body = array_replace([
            'checkout_id' => $checkoutId,
            'redirect_url' => $redirectUrl,
            'creation_date' => '2026-04-25T10:30:00Z',
            'reference_id' => $referenceId,
            'metadata' => [],
        ], $overrides);

        Http::fake([
            trim($apiBaseUrl, '/').'/v3/checkout/schooling' => Http::response($body, 200, [
                'tx_id' => $txId ?? (string) Str::uuid(),
            ]),
        ]);

        return $body;
    }

    /**
     * Fake a 400 validation-error response for either checkout endpoint.
     *
     * @param  array<int, array<string, string>>  $errors
     */
    public static function fakeValidationError(
        array $errors,
        string $endpoint = 'v3/checkout',
        string $apiBaseUrl = 'https://api.sandbox.jeel.co',
    ): void {
        Http::fake([
            trim($apiBaseUrl, '/').'/'.ltrim($endpoint, '/') => Http::response([
                'errors' => $errors,
            ], 400, ['tx_id' => (string) Str::uuid()]),
        ]);
    }

    /**
     * Fake a successful refund (plan withdrawal) submission response.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    public static function fakeRefundSubmitted(
        ?string $withdrawalRequestId = null,
        string $status = 'DONE',
        ?string $referenceId = null,
        array $overrides = [],
        string $apiBaseUrl = 'https://api.sandbox.jeel.co',
        ?string $txId = null,
    ): array {
        $withdrawalRequestId ??= (string) Str::uuid();

        $body = array_replace([
            'withdrawalRequestId' => $withdrawalRequestId,
            'status' => $status,
            'referenceId' => $referenceId,
        ], $overrides);

        Http::fake([
            trim($apiBaseUrl, '/').'/v1/refund' => Http::response($body, 200, [
                'tx_id' => $txId ?? (string) Str::uuid(),
            ]),
        ]);

        return $body;
    }

    /**
     * Fake a refund status lookup (GET /v1/refund/{id}) response.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    public static function fakeRefundStatus(
        string $refundId,
        string $status = 'DONE',
        ?string $rejectionReason = null,
        ?string $referenceId = null,
        array $overrides = [],
        string $apiBaseUrl = 'https://api.sandbox.jeel.co',
        ?string $txId = null,
    ): array {
        $body = array_replace([
            'status' => $status,
            'rejectionReason' => $rejectionReason,
            'referenceId' => $referenceId,
        ], $overrides);

        Http::fake([
            trim($apiBaseUrl, '/')."/v1/refund/{$refundId}" => Http::response($body, 200, [
                'tx_id' => $txId ?? (string) Str::uuid(),
            ]),
        ]);

        return $body;
    }

    /**
     * Sign a JeelPay webhook payload with the given secret using HMAC-SHA256.
     */
    public static function sign(string $rawBody, string $secret): string
    {
        return base64_encode(hash_hmac('sha256', $rawBody, $secret, true));
    }

    /**
     * Build a webhook payload (JSON string) plus matching X-Jeel-Signature header.
     *
     * @param  array<string, mixed>  $metadata
     * @return array{body: string, headers: array<string, string>}
     */
    public static function signedWebhook(
        string $secret,
        string $checkoutId = 'chk_abc',
        string $status = 'SUCCEEDED',
        string $checkoutType = 'ITEMS',
        ?string $referenceId = 'order_1234',
        array $metadata = [],
    ): array {
        $body = json_encode([
            'checkout_id' => $checkoutId,
            'status' => $status,
            'checkout_type' => $checkoutType,
            'reference_id' => $referenceId,
            'metadata' => $metadata,
        ], JSON_THROW_ON_ERROR);

        return [
            'body' => $body,
            'headers' => [
                'X-Jeel-Signature' => self::sign($body, $secret),
                'Content-Type' => 'application/json',
            ],
        ];
    }

    /**
     * Assert a request was sent to a specific JeelPay endpoint.
     */
    public static function assertSentTo(string $url): void
    {
        Http::assertSent(fn (Request $request): bool => $request->url() === $url);
    }

    /**
     * Assert no calls were made.
     */
    public static function assertNothingSent(): void
    {
        Http::assertNothingSent();
    }

    public static function assertSentCount(int $count): void
    {
        Assert::assertSame($count, Http::recorded()->count());
    }
}
