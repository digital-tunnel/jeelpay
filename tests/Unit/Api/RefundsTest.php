<?php

declare(strict_types=1);

use DigitalTunnel\JeelPay\Enums\RefundStatus;
use DigitalTunnel\JeelPay\Facades\JeelPay;
use DigitalTunnel\JeelPay\Models\JeelPayRefund;
use DigitalTunnel\JeelPay\Testing\JeelPayFake;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    JeelPayFake::fakeAuth();
});

it('submits a refund with the documented camelCase body and persists the record', function () {
    JeelPayFake::fakeRefundSubmitted(
        withdrawalRequestId: 'wd_abc',
        status: 'DONE',
        referenceId: 'ref_9',
        txId: 'tx_refund',
    );

    $refund = JeelPay::refunds()->submit('chk_x', 150.0, 'Customer cancelled enrollment', 'ref_9');

    expect($refund->id)->toBe('wd_abc');
    expect($refund->status)->toBe(RefundStatus::Done);
    expect($refund->isDone())->toBeTrue();
    expect($refund->checkoutId)->toBe('chk_x');
    expect($refund->referenceId)->toBe('ref_9');
    expect($refund->txId)->toBe('tx_refund');

    Http::assertSent(fn (Request $r) => $r->method() === 'POST'
        && $r->url() === 'https://api.sandbox.jeel.co/v1/refund'
        && $r->data() === [
            'installmentRequestId' => 'chk_x',
            'amount' => 150.0,
            'reason' => 'Customer cancelled enrollment',
            'referenceId' => 'ref_9',
        ]);

    expect(JeelPayRefund::query()->where('refund_id', 'wd_abc')->first()->status)->toBe('DONE');
});

it('omits referenceId from the body when not provided', function () {
    JeelPayFake::fakeRefundSubmitted(withdrawalRequestId: 'wd_1', status: 'PENDING');

    JeelPay::refunds()->submit('chk_y', 99.99, 'Overpayment');

    Http::assertSent(fn (Request $r) => $r->data() === [
        'installmentRequestId' => 'chk_y',
        'amount' => 99.99,
        'reason' => 'Overpayment',
    ]);
});

it('validates submit arguments before calling the API', function () {
    expect(fn () => JeelPay::refunds()->submit('', 10.0, 'x'))
        ->toThrow(InvalidArgumentException::class);

    expect(fn () => JeelPay::refunds()->submit('chk', 0.0, 'x'))
        ->toThrow(InvalidArgumentException::class);

    expect(fn () => JeelPay::refunds()->submit('chk', 10.0, ' '))
        ->toThrow(InvalidArgumentException::class);

    Http::assertNothingSent();
});

it('fetches refund status and captures the rejection reason', function () {
    JeelPayFake::fakeRefundStatus(
        refundId: 'wd_abc',
        status: 'REJECTED',
        rejectionReason: 'Checkout not eligible',
        referenceId: 'ref_9',
        txId: 'tx_status',
    );

    $refund = JeelPay::refunds()->find('wd_abc');

    expect($refund->id)->toBe('wd_abc');
    expect($refund->status)->toBe(RefundStatus::Rejected);
    expect($refund->isRejected())->toBeTrue();
    expect($refund->rejectionReason)->toBe('Checkout not eligible');
    expect($refund->referenceId)->toBe('ref_9');
});

it('maps a DONE refund status', function () {
    JeelPayFake::fakeRefundStatus(refundId: 'wd_2', status: 'DONE');

    $refund = JeelPay::refunds()->find('wd_2');

    expect($refund->status)->toBe(RefundStatus::Done);
    expect($refund->rejectionReason)->toBeNull();
});
