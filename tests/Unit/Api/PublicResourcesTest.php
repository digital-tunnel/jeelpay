<?php

declare(strict_types=1);

use DigitalTunnel\JeelPay\DTOs\EducationalYear;
use DigitalTunnel\JeelPay\Facades\JeelPay;
use DigitalTunnel\JeelPay\Testing\JeelPayFake;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

it('lists educational years from the live paginated `content` envelope', function () {
    JeelPayFake::fakeAuth();
    Http::fake([
        'https://api.sandbox.jeel.co/v1/public/educational-years' => Http::response([
            'content' => [
                ['id' => 'e71a200f-3d00-4efa-809f-5ea53c1e7d59', 'gregorian' => '2025-2026', 'hijri' => '1447-1448', 'active' => true],
                ['id' => '4d026655-203f-4cbd-9b14-f331d8558364', 'gregorian' => '2024-2025', 'hijri' => '1445-1446', 'active' => true],
            ],
            'totalElements' => 2,
        ], 200, ['tx_id' => 'tx_pub']),
    ]);

    $years = JeelPay::public()->educationalYears();

    expect($years)->toHaveCount(2);
    expect($years[0])->toBeInstanceOf(EducationalYear::class);
    expect($years[0]->id)->toBe('e71a200f-3d00-4efa-809f-5ea53c1e7d59');
    expect($years[0]->gregorian)->toBe('2025-2026');
    expect($years[0]->hijri)->toBe('1447-1448');
    expect($years[0]->name)->toBe('2025-2026');                 // gregorian wins by default
    expect($years[1]->id)->toBe('4d026655-203f-4cbd-9b14-f331d8558364');

    // JeelPay requires the bearer here despite the /public/ path — verified live.
    Http::assertSent(function (Request $request): bool {
        return $request->url() === 'https://api.sandbox.jeel.co/v1/public/educational-years'
            && $request->hasHeader('Authorization');
    });
});

it('also accepts a flat top-level array (legacy shape)', function () {
    JeelPayFake::fakeAuth();
    Http::fake([
        'https://api.sandbox.jeel.co/v1/public/educational-years' => Http::response([
            ['id' => 'year-1', 'name' => '2025-2026', 'active' => true],
        ], 200),
    ]);

    $years = JeelPay::public()->educationalYears();

    expect($years)->toHaveCount(1);
    expect($years[0]->id)->toBe('year-1');
    expect($years[0]->name)->toBe('2025-2026');
});

it('also accepts a {data: [...]} envelope (legacy shape)', function () {
    JeelPayFake::fakeAuth();
    Http::fake([
        'https://api.sandbox.jeel.co/v1/public/educational-years' => Http::response([
            'data' => [
                ['id' => 'year-1', 'name' => '2025-2026', 'active' => true],
            ],
        ], 200),
    ]);

    $years = JeelPay::public()->educationalYears();

    expect($years)->toHaveCount(1);
    expect($years[0]->id)->toBe('year-1');
});
