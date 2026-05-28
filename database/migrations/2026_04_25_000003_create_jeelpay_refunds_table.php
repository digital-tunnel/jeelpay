<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jeelpay_refunds', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('refund_id')->unique();
            // GET /v1/refund/{id} doesn't echo checkout_id, so we keep this
            // nullable and fill it in from POST /v1/refund.
            $table->string('checkout_id')->nullable()->index();
            $table->string('status', 32);
            // Populated by JeelPay when a refund is REJECTED.
            $table->text('rejection_reason')->nullable();
            // Caller-supplied business reference echoed back by JeelPay.
            $table->string('reference_id')->nullable()->index();
            $table->string('tx_id')->nullable()->index();
            $table->json('response_payload')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jeelpay_refunds');
    }
};
