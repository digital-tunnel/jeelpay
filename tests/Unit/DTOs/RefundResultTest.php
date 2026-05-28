<?php

declare(strict_types=1);

use DigitalTunnel\JeelPay\DTOs\RefundResult;
use DigitalTunnel\JeelPay\Enums\RefundStatus;

it('parses a submit response using withdrawalRequestId', function () {
    $result = RefundResult::fromArray([
        'withdrawalRequestId' => 'wd_1',
        'status' => 'DONE',
        'referenceId' => 'ref_1',
    ], checkoutId: 'chk_1', txId: 'tx_1');

    expect($result->id)->toBe('wd_1');
    expect($result->status)->toBe(RefundStatus::Done);
    expect($result->isDone())->toBeTrue();
    expect($result->referenceId)->toBe('ref_1');
    expect($result->checkoutId)->toBe('chk_1');
    expect($result->txId)->toBe('tx_1');
    expect($result->rejectionReason)->toBeNull();
});

it('falls back to the provided id when the status endpoint omits it', function () {
    $result = RefundResult::fromArray([
        'status' => 'REJECTED',
        'rejectionReason' => 'Not eligible',
    ], fallbackId: 'wd_2');

    expect($result->id)->toBe('wd_2');
    expect($result->status)->toBe(RefundStatus::Rejected);
    expect($result->isRejected())->toBeTrue();
    expect($result->rejectionReason)->toBe('Not eligible');
});

it('keeps backward compatibility with a legacy id field', function () {
    $result = RefundResult::fromArray(['id' => 'legacy_1', 'status' => 'PENDING']);

    expect($result->id)->toBe('legacy_1');
    expect($result->status)->toBe(RefundStatus::Pending);
    expect($result->status?->isTerminal())->toBeFalse();
});

it('exposes an unknown status as raw without an enum', function () {
    $result = RefundResult::fromArray(['withdrawalRequestId' => 'wd_3', 'status' => 'SOMETHING_NEW']);

    expect($result->status)->toBeNull();
    expect($result->rawStatus)->toBe('SOMETHING_NEW');
});
