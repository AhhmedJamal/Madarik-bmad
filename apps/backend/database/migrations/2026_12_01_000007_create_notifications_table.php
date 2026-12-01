<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained('accounts')->cascadeOnDelete();
            $table->foreignId('child_id')->nullable()->constrained('children')->cascadeOnDelete();
            $table->enum('type', ['badge_awarded', 'subscription_reminder', 'subscription_expired', 'system']);
            $table->string('title', 150);
            $table->text('body');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->index(['account_id', 'read_at', 'created_at'], 'idx_notif_account_read');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
