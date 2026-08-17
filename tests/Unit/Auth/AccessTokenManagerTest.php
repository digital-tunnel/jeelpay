<?php

declare(strict_types=1);

use DigitalTunnel\JeelPay\Auth\AccessTokenManager;
use DigitalTunnel\JeelPay\Exceptions\AuthenticationException;
use DigitalTunnel\JeelPay\Testing\JeelPayFake;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

it('mints a token via an x-www-form-urlencoded request and caches it', function () {
    JeelPayFake::fakeAuth('jwt_abc');

    $token = app(AccessTokenManager::class)->token();

    expect($token->accessToken)->toBe('jwt_abc');
    expect($token->tokenType)->toBe('Bearer');

    // JeelPay's Keycloak auth server accepts only x-www-form-urlencoded and
    // 401s a multipart body (verified live 2026-08-17, despite docs saying
    // multipart) — this assertion guards against the 1.0.2 regression.
    Http::assertSent(function (Request $request): bool {
        return $request->url() === 'https://auth.sandbox.jeel.co/oauth2/token'
            && $request->method() === 'POST'
            && $request->isForm()
            && ! $request->isMultipart()
            && str_contains($request->body(), 'client_credentials');
    });

    expect(Cache::store('array')->get('jeelpay.access_token'))->toMatchArray([
        'access_token' => 'jwt_abc',
        'token_type' => 'Bearer',
    ]);
});

it('reuses the cached token on subsequent calls', function () {
    JeelPayFake::fakeAuth('jwt_first');

    $manager = app(AccessTokenManager::class);

    $manager->token();
    $manager->token();
    $manager->token();

    // Only one auth call should have been made.
    expect(Http::recorded(fn (Request $req) => str_contains($req->url(), '/oauth2/token'))->count())
        ->toBe(1);
});

it('refreshes when the cached token is within the expiry buffer', function () {
    Cache::store('array')->put('jeelpay.access_token', [
        'access_token' => 'expired',
        'token_type' => 'Bearer',
        'expires_at' => time() + 5, // within the 30s buffer
    ], 60);

    JeelPayFake::fakeAuth('jwt_fresh');

    $token = app(AccessTokenManager::class)->token();

    expect($token->accessToken)->toBe('jwt_fresh');
});

it('throws AuthenticationException on invalid credentials', function () {
    Http::fake([
        'https://auth.sandbox.jeel.co/oauth2/token' => Http::response([
            'error' => 'invalid_client',
            'error_description' => 'bad creds',
        ], 401),
    ]);

    expect(fn () => app(AccessTokenManager::class)->token())
        ->toThrow(AuthenticationException::class);
});
