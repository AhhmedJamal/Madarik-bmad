<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('children', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained('accounts')->cascadeOnDelete();
            $table->string('name', 50);
            $table->date('date_of_birth');
            $table->enum('gender', ['male', 'female']);
            $table->enum('status', ['active', 'deactivated'])->default('active');
            $table->enum('pre_parent_deactivation_status', ['active', 'deactivated'])->nullable();
            $table->unsignedInteger('badges_count')->default(0);
            $table->timestamp('last_activity_at')->nullable();
            $table->timestamps();

            $table->unique(['account_id', 'name'], 'uq_child_account_name');
            $table->index(['account_id', 'status'], 'idx_children_account_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('children');
    }
};
