<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained('accounts')->cascadeOnDelete();
            $table->foreignId('subscription_id')->constrained('subscriptions')->cascadeOnDelete();
            $table->enum('gateway', ['moyasar', 'streampay'])->default('moyasar');
            $table->string('gateway_transaction_id', 120)->nullable();
            $table->string('idempotency_key', 64)->unique();
            $table->decimal('amount', 10, 2);
            $table->char('currency', 3)->default('SAR');
            $table->enum('status', ['pending', 'paid', 'failed', 'cancelled', 'timed_out'])->default('pending');
            $table->json('raw_payload')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->unique(['gateway', 'gateway_transaction_id'], 'uq_gateway_tx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
