<?php

declare(strict_types=1);

namespace DigitalTunnel\JeelPay\Models;

use DigitalTunnel\JeelPay\Enums\CheckoutStatus;
use DigitalTunnel\JeelPay\Enums\CheckoutType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $fingerprint
 * @property string $checkout_id
 * @property string $status
 * @property string $checkout_type
 * @property ?string $reference_id
 * @property array<string, mixed>|null $metadata
 * @property array<string, mixed> $payload
 * @property Carbon $received_at
 * @property ?Carbon $processed_at
 */
class JeelPayWebhookEvent extends Model
{
    use HasUlids;

    protected $table = 'jeelpay_webhook_events';

    /** @var list<string> */
    protected $fillable = [
        'fingerprint',
        'checkout_id',
        'status',
        'checkout_type',
        'reference_id',
        'metadata',
        'payload',
        'received_at',
        'processed_at',
    ];

    protected $casts = [
        'metadata' => 'array',
        'payload' => 'array',
        'received_at' => 'datetime',
        'processed_at' => 'datetime',
    ];

    /**
     * @param  Builder<JeelPayWebhookEvent>  $query
     * @return Builder<JeelPayWebhookEvent>
     */
    public function scopeUnprocessed(Builder $query): Builder
    {
        return $query->whereNull('processed_at');
    }

    /**
     * @param  Builder<JeelPayWebhookEvent>  $query
     * @return Builder<JeelPayWebhookEvent>
     */
    public function scopeProcessed(Builder $query): Builder
    {
        return $query->whereNotNull('processed_at');
    }

    /**
     * @param  Builder<JeelPayWebhookEvent>  $query
     * @return Builder<JeelPayWebhookEvent>
     */
    public function scopeForCheckout(Builder $query, string $checkoutId): Builder
    {
        return $query->where('checkout_id', $checkoutId);
    }

    public function markProcessed(): void
    {
        $this->forceFill(['processed_at' => now()])->save();
    }

    public function isProcessed(): bool
    {
        return $this->processed_at !== null;
    }

    public function statusEnum(): ?CheckoutStatus
    {
        return CheckoutStatus::tryFrom($this->status);
    }

    public function typeEnum(): ?CheckoutType
    {
        return CheckoutType::tryFrom($this->checkout_type);
    }
}
