<?php

declare(strict_types=1);

use DigitalTunnel\JeelPay\ValueObjects\Buyer;

it('builds a buyer with the documented Saudi mobile pattern', function () {
    $buyer = Buyer::make('Essa', 'Alshammari', '512345678', email: 'essa@example.com', nationalId: '1234567890');

    expect($buyer->toArray())->toBe([
        'first_name' => 'Essa',
        'last_name' => 'Alshammari',
        'mobile_number' => '512345678',
        'email' => 'essa@example.com',
        'national_id' => '1234567890',
    ]);
});

it('rejects a mobile number that does not start with 5', function () {
    Buyer::make('A', 'B', '012345678');
})->throws(InvalidArgumentException::class, 'Saudi mobile');

it('rejects a national id that is not 10 digits or starts wrong', function () {
    Buyer::make('A', 'B', '512345678', nationalId: '9999999999');
})->throws(InvalidArgumentException::class, 'national_id');

it('omits optional fields when null/empty', function () {
    $buyer = Buyer::make('A', 'B', '512345678');

    expect($buyer->toArray())->toBe([
        'first_name' => 'A',
        'last_name' => 'B',
        'mobile_number' => '512345678',
    ]);
});
