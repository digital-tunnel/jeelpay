<?php

declare(strict_types=1);

namespace DigitalTunnel\JeelPay\Models;

use DigitalTunnel\JeelPay\Enums\RefundStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

/**
 * @property string $id
 * @property string $refund_id
 * @property ?string $checkout_id
 * @property string $status
 * @property ?string $rejection_reason
 * @property ?string $reference_id
 * @property ?string $tx_id
 * @property array<string, mixed>|null $response_payload
 */
class JeelPayRefund extends Model
{
    use HasUlids;

    protected $table = 'jeelpay_refunds';

    /** @var list<string> */
    protected $fillable = [
        'refund_id',
        'checkout_id',
        'status',
        'rejection_reason',
        'reference_id',
        'tx_id',
        'response_payload',
    ];

    protected $casts = [
        'response_payload' => 'array',
    ];

    public function statusEnum(): ?RefundStatus
    {
        return RefundStatus::tryFrom($this->status);
    }

    public function isDone(): bool
    {
        return $this->statusEnum()?->isDone() ?? false;
    }

    /**
     * @param  Builder<JeelPayRefund>  $query
     * @return Builder<JeelPayRefund>
     */
    public function scopeForCheckout(Builder $query, string $checkoutId): Builder
    {
        return $query->where('checkout_id', $checkoutId);
    }
}
