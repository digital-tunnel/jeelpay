<?php

declare(strict_types=1);

namespace DigitalTunnel\JeelPay\Models;

use DigitalTunnel\JeelPay\Enums\CheckoutStatus;
use DigitalTunnel\JeelPay\Enums\CheckoutType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $idempotency_key
 * @property ?string $checkout_id
 * @property string $checkout_type
 * @property string $status
 * @property ?string $reference_id
 * @property ?string $redirect_url
 * @property ?string $tx_id
 * @property ?string $payable_type
 * @property ?string $payable_id
 * @property array<string, mixed>|null $metadata
 * @property array<string, mixed>|null $request_payload
 * @property array<string, mixed>|null $response_payload
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
class JeelPayCheckout extends Model
{
    use HasUlids;

    protected $table = 'jeelpay_checkouts';

    /** @var list<string> */
    protected $fillable = [
        'idempotency_key',
        'checkout_id',
        'checkout_type',
        'status',
        'reference_id',
        'redirect_url',
        'tx_id',
        'payable_type',
        'payable_id',
        'metadata',
        'request_payload',
        'response_payload',
    ];

    protected $casts = [
        'metadata' => 'array',
        'request_payload' => 'array',
        'response_payload' => 'array',
    ];

    /**
     * @return MorphTo<Model, $this>
     */
    public function payable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @param  Builder<JeelPayCheckout>  $query
     * @return Builder<JeelPayCheckout>
     */
    public function scopeStatus(Builder $query, CheckoutStatus|string $status): Builder
    {
        return $query->where('status', $status instanceof CheckoutStatus ? $status->value : $status);
    }

    public function statusEnum(): ?CheckoutStatus
    {
        return CheckoutStatus::tryFrom($this->status);
    }

    public function typeEnum(): ?CheckoutType
    {
        return CheckoutType::tryFrom($this->checkout_type);
    }

    public function isPaid(): bool
    {
        return $this->statusEnum() === CheckoutStatus::Succeeded;
    }
}
