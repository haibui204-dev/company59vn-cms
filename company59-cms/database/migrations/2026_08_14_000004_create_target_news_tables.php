<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. News Categories
        if (!Schema::hasTable('news_categories')) {
            Schema::create('news_categories', function (Blueprint $table) {
                $table->id();
                $table->string('slug', 128)->unique();
                $table->integer('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        // 2. News Category Translations
        if (!Schema::hasTable('news_category_translations')) {
            Schema::create('news_category_translations', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('category_id');
                $table->string('locale', 10);
                $table->string('name', 255);
                $table->timestamps();

                $table->unique(['category_id', 'locale'], 'uk_news_cat_locale');
                $table->foreign('category_id')->references('id')->on('news_categories')->onDelete('cascade');
            });
        }

        // 3. News Articles
        if (!Schema::hasTable('news_articles')) {
            Schema::create('news_articles', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('category_id');
                $table->string('slug', 191)->unique();
                $table->unsignedBigInteger('featured_image_id')->nullable();
                $table->boolean('is_hot')->default(false);
                $table->boolean('is_active')->default(true);
                $table->unsignedBigInteger('view_count')->default(0);
                $table->timestamp('published_at')->useCurrent();
                $table->integer('sort_order')->default(0);
                $table->timestamps();

                $table->index(['category_id', 'is_active']);
                $table->index(['is_active', 'is_hot', 'published_at']);
                $table->foreign('category_id')->references('id')->on('news_categories')->onDelete('restrict');
                $table->foreign('featured_image_id')->references('id')->on('media')->onDelete('set null');
            });
        }

        // 4. News Article Translations
        if (!Schema::hasTable('news_article_translations')) {
            Schema::create('news_article_translations', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('news_article_id');
                $table->string('locale', 10);
                $table->string('title', 255);
                $table->text('summary')->nullable();
                $table->longText('content');
                $table->string('meta_title', 255)->nullable();
                $table->text('meta_description')->nullable();
                $table->timestamps();

                $table->unique(['news_article_id', 'locale'], 'uk_news_locale');
                $table->foreign('news_article_id')->references('id')->on('news_articles')->onDelete('cascade');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('news_article_translations');
        Schema::dropIfExists('news_articles');
        Schema::dropIfExists('news_category_translations');
        Schema::dropIfExists('news_categories');
    }
};
