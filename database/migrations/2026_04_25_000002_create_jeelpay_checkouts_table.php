<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jeelpay_checkouts', function (Blueprint $table) {
            $table->ulid('id')->primary();
            // Idempotency-Key sent on POST. Nullable because webhook-mirrored
            // and find()-mirrored rows can pre-exist before any locally-issued
            // POST happened (or come from a different system).
            $table->string('idempotency_key')->nullable()->unique();
            $table->string('checkout_id')->nullable()->unique();
            $table->string('checkout_type', 32); // ITEMS / SCHOOLING
            $table->string('status', 32)->default('PENDING');
            $table->string('reference_id')->nullable()->index();
            $table->string('redirect_url', 1000)->nullable();
            $table->string('tx_id')->nullable()->index();
            $table->nullableMorphs('payable');
            $table->json('metadata')->nullable();
            $table->json('request_payload')->nullable();
            $table->json('response_payload')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index(['checkout_type', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jeelpay_checkouts');
    }
};
