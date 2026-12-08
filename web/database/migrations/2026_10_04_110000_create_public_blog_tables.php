<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('blog_articles', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('title');
            $table->text('summary');
            $table->longText('body');
            $table->string('title_en')->nullable();
            $table->text('summary_en')->nullable();
            $table->longText('body_en')->nullable();
            $table->string('category', 60)->default('belajar');
            $table->string('author_name')->default('Grovehill & Co');
            $table->string('status', 20)->default('draft');
            $table->boolean('is_featured')->default(false);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'published_at']);
            $table->index(['category', 'status', 'published_at']);
        });
        Schema::create('blog_article_sources', function (Blueprint $table) {
            $table->id();
            $table->foreignId('article_id')->constrained('blog_articles')->cascadeOnDelete();
            $table->string('title');
            $table->string('publisher');
            $table->text('url');
            $table->date('published_on')->nullable();
            $table->date('accessed_on')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blog_article_sources');
        Schema::dropIfExists('blog_articles');
    }
};
