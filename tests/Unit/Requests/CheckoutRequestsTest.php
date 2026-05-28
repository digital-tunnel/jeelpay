<?php

declare(strict_types=1);

use DigitalTunnel\JeelPay\Requests\ItemsCheckoutRequest;
use DigitalTunnel\JeelPay\Requests\SchoolingCheckoutRequest;
use DigitalTunnel\JeelPay\ValueObjects\Buyer;
use DigitalTunnel\JeelPay\ValueObjects\Item;
use DigitalTunnel\JeelPay\ValueObjects\Student;
use DigitalTunnel\JeelPay\ValueObjects\Urls;

it('serialises a complete Items checkout request', function () {
    $request = ItemsCheckoutRequest::make()
        ->buyer(Buyer::make('Essa', 'Alshammari', '512345678', email: 'essa@example.com'))
        ->addItem(Item::make(
            name: 'Data Science Diploma',
            quantity: 1,
            totalCost: 3500.00,
            referenceId: 'course_456',
            unitPrice: 3500.00,
            entityId: 'entity-uuid',
        ))
        ->urls(Urls::make('https://app.test/return', 'https://app.test/webhook'))
        ->referenceId('order_1234')
        ->metadata(['student_id' => 'STU-001']);

    $body = $request->toArray();

    expect($body['reference_id'])->toBe('order_1234');
    expect($body['buyer']['mobile_number'])->toBe('512345678');
    expect($body['items'])->toHaveCount(1);
    expect($body['items'][0]['total_cost'])->toBe(3500.00);
    expect($body['items'][0]['entity_id'])->toBe('entity-uuid');
    expect($body['urls']['notification_url'])->toBe('https://app.test/webhook');
    expect($body['metadata'])->toBe(['student_id' => 'STU-001']);
});

it('serialises a Schooling checkout with multiple students', function () {
    $request = SchoolingCheckoutRequest::make()
        ->buyer(Buyer::make('Zayed', 'Al-Abbad', '512345678'))
        ->addStudent(Student::make('Sibling 1', '2000000001', 'school-uuid', 'year-uuid', 8500.0))
        ->addStudent(Student::make('Sibling 2', '2000000002', 'school-uuid', 'year-uuid', 7500.0))
        ->urls(Urls::make('https://school.test/return', 'https://school.test/webhook'))
        ->metadata(['grade' => '5']);

    $body = $request->toArray();

    expect($body['students'])->toHaveCount(2);
    expect($body['students'][0]['cost'])->toBe(8500.0);
    expect($body['metadata'])->toBe(['grade' => '5']);
});

it('emits a top-level school_name when set', function () {
    $body = SchoolingCheckoutRequest::make()
        ->buyer(Buyer::make('A', 'B', '512345678'))
        ->addStudent(Student::make('S', '2000000001', 'school-uuid', 'year-uuid', 1000.0))
        ->urls(Urls::make('https://school.test/return', 'https://school.test/webhook'))
        ->schoolName('مدرسة ابن رشد - الرياض')
        ->toArray();

    expect($body['school_name'])->toBe('مدرسة ابن رشد - الرياض');
});

it('omits school_name when not set', function () {
    $body = SchoolingCheckoutRequest::make()
        ->buyer(Buyer::make('A', 'B', '512345678'))
        ->addStudent(Student::make('S', '2000000001', 'school-uuid', 'year-uuid', 1000.0))
        ->urls(Urls::make('https://school.test/return', 'https://school.test/webhook'))
        ->toArray();

    expect($body)->not->toHaveKey('school_name');
});

it('throws when buyer is missing', function () {
    ItemsCheckoutRequest::make()
        ->addItem(Item::make('X', 1, 100.0, 'r1'))
        ->urls(Urls::make('https://a.test', 'https://b.test'))
        ->toArray();
})->throws(InvalidArgumentException::class, 'Buyer is required');

it('throws when items array is empty', function () {
    ItemsCheckoutRequest::make()
        ->buyer(Buyer::make('A', 'B', '512345678'))
        ->urls(Urls::make('https://a.test', 'https://b.test'))
        ->toArray();
})->throws(InvalidArgumentException::class, 'At least one item');

it('is immutable — fluent calls return clones', function () {
    $base = ItemsCheckoutRequest::make()
        ->buyer(Buyer::make('A', 'B', '512345678'))
        ->addItem(Item::make('X', 1, 100.0, 'r1'))
        ->urls(Urls::make('https://a.test', 'https://b.test'));

    $with = $base->with('foo', 'bar');

    expect($base->toArray())->not->toHaveKey('metadata');
    expect($with->toArray()['metadata'])->toBe(['foo' => 'bar']);
});
