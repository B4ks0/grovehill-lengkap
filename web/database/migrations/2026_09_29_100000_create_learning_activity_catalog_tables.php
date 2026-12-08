<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('learning_activities', function (Blueprint $table) {
            $table->id();
            $table->string('category', 20)->index();
            $table->string('level', 5)->index();
            $table->string('title');
            $table->text('summary');
            $table->text('instructions')->nullable();
            $table->unsignedSmallInteger('estimated_minutes')->default(15);
            $table->json('questions');
            $table->boolean('is_published')->default(true)->index();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['category', 'level', 'title'], 'learning_activities_catalog_unique');
        });

        Schema::create('learning_activity_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('learning_activity_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->json('answers')->nullable();
            $table->unsignedSmallInteger('score')->nullable();
            $table->unsignedSmallInteger('max_score')->default(0);
            $table->string('status', 20)->default('draft')->index();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();
            $table->unique(['learning_activity_id', 'user_id'], 'learning_activity_attempt_user_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('learning_activity_attempts');
        Schema::dropIfExists('learning_activities');
    }
};
