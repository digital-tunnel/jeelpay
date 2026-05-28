<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jeelpay_webhook_events', function (Blueprint $table) {
            $table->ulid('id')->primary();
            // SHA-256 hash of (checkout_id|status|raw_body) — JeelPay does not provide an event id.
            $table->string('fingerprint', 64)->unique();
            $table->string('checkout_id')->index();
            $table->string('status', 32);
            $table->string('checkout_type', 32);
            $table->string('reference_id')->nullable()->index();
            $table->json('metadata')->nullable();
            $table->json('payload');
            $table->timestamp('received_at');
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jeelpay_webhook_events');
    }
};
