<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained('accounts')->cascadeOnDelete();
            $table->foreignId('package_id')->constrained('packages');
            $table->enum('status', ['pending', 'active', 'expired', 'cancelled_renewal', 'lifetime'])->default('pending');
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->string('cancelled_reason')->nullable();
            $table->timestamp('reminded_7d_at')->nullable();
            $table->timestamp('reminded_3d_at')->nullable();
            $table->timestamp('expired_notified_at')->nullable();
            $table->timestamps();

            $table->index(['account_id', 'status'], 'idx_sub_account_status');
            $table->index(['status', 'ends_at'], 'idx_sub_ends_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscriptions');
    }
};
