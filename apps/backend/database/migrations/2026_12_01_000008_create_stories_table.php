<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stories', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('title', 200);
            $table->string('thumbnail_key', 255);
            $table->string('cover_photo_key', 255);
            $table->string('pdf_key', 255)->nullable();
            $table->enum('access_type', ['free', 'paid'])->default('free');
            $table->enum('age_group', ['5-9', '10-12', '13-15']);
            $table->string('level_name', 100);
            $table->string('outcome_name', 150);
            $table->string('indicator_name', 150);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['is_active', 'access_type', 'age_group'], 'idx_stories_visibility');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stories');
    }
};
