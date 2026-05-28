<?php

declare(strict_types=1);

use DigitalTunnel\JeelPay\DTOs\CheckoutResult;
use DigitalTunnel\JeelPay\DTOs\CheckoutStatusResult;
use DigitalTunnel\JeelPay\Enums\CheckoutStatus;
use DigitalTunnel\JeelPay\Enums\CheckoutType;
use DigitalTunnel\JeelPay\Exceptions\IdempotencyConflictException;
use DigitalTunnel\JeelPay\Exceptions\ValidationException;
use DigitalTunnel\JeelPay\Facades\JeelPay;
use DigitalTunnel\JeelPay\Models\JeelPayCheckout;
use DigitalTunnel\JeelPay\Requests\ItemsCheckoutRequest;
use DigitalTunnel\JeelPay\Requests\SchoolingCheckoutRequest;
use DigitalTunnel\JeelPay\Testing\JeelPayFake;
use DigitalTunnel\JeelPay\ValueObjects\Buyer;
use DigitalTunnel\JeelPay\ValueObjects\Item;
use DigitalTunnel\JeelPay\ValueObjects\Student;
use DigitalTunnel\JeelPay\ValueObjects\Urls;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    JeelPayFake::fakeAuth('jwt_test');
});

it('creates an Items checkout with idempotency, bearer auth, and tx_id capture', function () {
    $fixture = JeelPayFake::fakeItemsCheckoutCreated(
        checkoutId: '9e79d502-231d-449b-b419-a674b687df51',
        referenceId: 'order_1234',
        txId: 'tx_abc',
    );

    $result = JeelPay::checkouts()->createItems(
        ItemsCheckoutRequest::make()
            ->buyer(Buyer::make('Essa', 'Alshammari', '512345678'))
            ->addItem(Item::make('Course', 1, 3500.00, 'course_1', entityId: 'entity-1'))
            ->urls(Urls::make('https://app.test/return', 'https://app.test/webhook'))
            ->referenceId('order_1234'),
        idempotencyKey: 'idem-key-1',
    );

    expect($result)->toBeInstanceOf(CheckoutResult::class);
    expect($result->checkoutId)->toBe($fixture['checkout_id']);
    expect($result->type)->toBe(CheckoutType::Items);
    expect($result->idempotencyKey)->toBe('idem-key-1');
    expect($result->txId)->toBe('tx_abc');

    Http::assertSent(function (Request $request): bool {
        return $request->method() === 'POST'
            && $request->url() === 'https://api.sandbox.jeel.co/v3/checkout'
            && ($request->header('Authorization')[0] ?? '') === 'Bearer jwt_test'
            && ($request->header('Idempotency-Key')[0] ?? '') === 'idem-key-1';
    });

    // Persistence should have written a row keyed by idempotency_key.
    $row = JeelPayCheckout::query()->where('idempotency_key', 'idem-key-1')->first();
    expect($row)->not->toBeNull();
    expect($row->checkout_id)->toBe($fixture['checkout_id']);
    expect($row->checkout_type)->toBe('ITEMS');
    expect($row->tx_id)->toBe('tx_abc');
});

it('auto-generates an idempotency key when one is not provided', function () {
    JeelPayFake::fakeItemsCheckoutCreated();

    $result = JeelPay::checkouts()->createItems(
        ItemsCheckoutRequest::make()
            ->buyer(Buyer::make('A', 'B', '512345678'))
            ->addItem(Item::make('X', 1, 100.0, 'r1'))
            ->urls(Urls::make('https://a.test', 'https://b.test')),
    );

    expect($result->idempotencyKey)->toMatch('/^[0-9a-f-]{36}$/');
});

it('creates a Schooling checkout against the schooling endpoint', function () {
    JeelPayFake::fakeSchoolingCheckoutCreated();

    $result = JeelPay::checkouts()->createSchooling(
        SchoolingCheckoutRequest::make()
            ->buyer(Buyer::make('Zayed', 'Al-Abbad', '512345678'))
            ->addStudent(Student::make('Nasser', '2098765432', 'school-uuid', 'year-uuid', 8500.0))
            ->urls(Urls::make('https://school.test/return', 'https://school.test/webhook')),
    );

    expect($result->type)->toBe(CheckoutType::Schooling);

    Http::assertSent(fn (Request $r) => $r->url() === 'https://api.sandbox.jeel.co/v3/checkout/schooling');
});

it('maps a 400 validation error to ValidationException carrying tx_id and structured errors', function () {
    JeelPayFake::fakeValidationError([
        ['id' => 'VALIDATION_ERROR', 'message' => 'mobile_number is invalid', 'description' => 'must match ^5[0-9]{8}$'],
    ]);

    try {
        JeelPay::checkouts()->createItems(
            ItemsCheckoutRequest::make()
                ->buyer(Buyer::make('A', 'B', '512345678'))
                ->addItem(Item::make('X', 1, 100.0, 'r1'))
                ->urls(Urls::make('https://a.test', 'https://b.test')),
        );
        expect()->fail('should have thrown');
    } catch (ValidationException $e) {
        expect($e->statusCode())->toBe(400);
        expect($e->firstErrorId())->toBe('VALIDATION_ERROR');
        expect($e->firstErrorMessage())->toBe('mobile_number is invalid');
        expect($e->firstErrorDescription())->toBe('must match ^5[0-9]{8}$');
        // The exception's main message combines field + description so it's actionable
        // when surfaced via Laravel's debug renderer or logs.
        expect($e->getMessage())->toBe('mobile_number is invalid: must match ^5[0-9]{8}$');
        expect($e->txId())->not->toBeNull();
    }
});

it('routes any 4xx with structured errors to ValidationException, not bare ApiException', function () {
    // Some Spring deployments respond with 412/415 for what are effectively validation
    // failures. Without this, callers had to catch ApiException too — not great DX.
    Http::fake([
        'https://api.sandbox.jeel.co/v3/checkout' => Http::response([
            'errors' => [['id' => 'VALIDATION_ERROR', 'message' => 'urls.notificationUrl', 'description' => 'must be a valid HTTPS URL']],
        ], 412, ['tx_id' => 'tx_412']),
    ]);

    expect(fn () => JeelPay::checkouts()->createItems(
        ItemsCheckoutRequest::make()
            ->buyer(Buyer::make('A', 'B', '512345678'))
            ->addItem(Item::make('X', 1, 100.0, 'r1'))
            ->urls(Urls::make('https://a.test', 'https://b.test')),
    ))->toThrow(ValidationException::class, 'urls.notificationUrl: must be a valid HTTPS URL');
});

it('falls back to top-level Spring envelope keys when errors[] is absent', function () {
    Http::fake([
        'https://api.sandbox.jeel.co/v3/checkout' => Http::response([
            'timestamp' => '2026-04-25T12:00:00Z',
            'status' => 400,
            'error' => 'Bad Request',
            'message' => 'JSON parse error: Unexpected character',
            'path' => '/v3/checkout',
        ], 400, ['tx_id' => 'tx_parse']),
    ]);

    try {
        JeelPay::checkouts()->createItems(
            ItemsCheckoutRequest::make()
                ->buyer(Buyer::make('A', 'B', '512345678'))
                ->addItem(Item::make('X', 1, 100.0, 'r1'))
                ->urls(Urls::make('https://a.test', 'https://b.test')),
        );
        expect()->fail('should have thrown');
    } catch (ValidationException $e) {
        expect($e->getMessage())->toBe('JSON parse error: Unexpected character');
    }
});

it('maps IDEMPOTENCY-001 to IdempotencyConflictException', function () {
    Http::fake([
        'https://api.sandbox.jeel.co/v3/checkout' => Http::response([
            'errors' => [['id' => 'IDEMPOTENCY-001', 'message' => 'already processing']],
        ], 400, ['tx_id' => 'tx_dup']),
    ]);

    expect(fn () => JeelPay::checkouts()->createItems(
        ItemsCheckoutRequest::make()
            ->buyer(Buyer::make('A', 'B', '512345678'))
            ->addItem(Item::make('X', 1, 100.0, 'r1'))
            ->urls(Urls::make('https://a.test', 'https://b.test')),
    ))->toThrow(IdempotencyConflictException::class);
});

it('fetches checkout status and persists the latest snapshot', function () {
    Http::fake([
        'https://api.sandbox.jeel.co/v3/checkout/chk_x' => Http::response([
            'checkout_id' => 'chk_x',
            'checkout_type' => 'ITEMS',
            'status' => 'SUCCEEDED',
            'reference_id' => 'order_99',
            'metadata' => ['k' => 'v'],
        ], 200, ['tx_id' => 'tx_status']),
    ]);

    $status = JeelPay::checkouts()->find('chk_x');

    expect($status)->toBeInstanceOf(CheckoutStatusResult::class);
    expect($status->status)->toBe(CheckoutStatus::Succeeded);
    expect($status->isPaid())->toBeTrue();
    expect($status->txId)->toBe('tx_status');

    expect(JeelPayCheckout::query()->where('checkout_id', 'chk_x')->first()->status)->toBe('SUCCEEDED');
});
