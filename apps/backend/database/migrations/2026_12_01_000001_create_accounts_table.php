<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accounts', function (Blueprint $table) {
            $table->id();
            $table->string('username', 50)->unique();
            $table->string('phone', 20)->unique();
            $table->string('password');
            $table->enum('role', ['parent', 'free_client', 'school_student', 'admin']);
            $table->enum('status', ['active', 'deactivated', 'suspended'])->default('active');
            $table->timestamp('phone_verified_at')->nullable();
            $table->unsignedBigInteger('last_active_child_id')->nullable();
            $table->enum('school_age_group', ['5-9', '10-12', '13-15'])->nullable();
            $table->unsignedInteger('badges_count')->default(0);
            $table->timestamps();

            $table->index(['role', 'status'], 'idx_accounts_role_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounts');
    }
};
