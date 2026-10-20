<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Project Categories
        if (!Schema::hasTable('project_categories')) {
            Schema::create('project_categories', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('parent_id')->nullable();
                $table->string('slug', 128)->unique();
                $table->integer('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->foreign('parent_id')->references('id')->on('project_categories')->onDelete('set null');
            });
        }

        // 2. Project Category Translations
        if (!Schema::hasTable('project_category_translations')) {
            Schema::create('project_category_translations', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('category_id');
                $table->string('locale', 10);
                $table->string('name', 255);
                $table->text('description')->nullable();
                $table->string('meta_title', 255)->nullable();
                $table->text('meta_description')->nullable();
                $table->timestamps();

                $table->unique(['category_id', 'locale'], 'uk_proj_cat_locale');
                $table->foreign('category_id')->references('id')->on('project_categories')->onDelete('cascade');
            });
        }

        // 3. Projects
        if (!Schema::hasTable('projects')) {
            Schema::create('projects', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('category_id');
                $table->string('slug', 191)->unique();
                $table->unsignedBigInteger('featured_image_id')->nullable();
                $table->string('investor', 255)->nullable();
                $table->string('location', 255)->nullable();
                $table->string('scale', 255)->nullable();
                $table->string('execution_time', 100)->nullable();
                $table->string('role', 255)->nullable();
                $table->boolean('is_featured')->default(false);
                $table->boolean('is_active')->default(true);
                $table->unsignedBigInteger('view_count')->default(0);
                $table->integer('sort_order')->default(0);
                $table->json('custom_fields')->nullable();
                $table->timestamps();

                $table->index(['category_id', 'is_active']);
                $table->index(['is_active', 'is_featured', 'sort_order']);
                $table->foreign('category_id')->references('id')->on('project_categories')->onDelete('restrict');
                $table->foreign('featured_image_id')->references('id')->on('media')->onDelete('set null');
            });
        }

        // 4. Project Translations
        if (!Schema::hasTable('project_translations')) {
            Schema::create('project_translations', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('project_id');
                $table->string('locale', 10);
                $table->string('title', 255);
                $table->text('summary')->nullable();
                $table->longText('content')->nullable();
                $table->string('meta_title', 255)->nullable();
                $table->text('meta_description')->nullable();
                $table->timestamps();

                $table->unique(['project_id', 'locale'], 'uk_project_locale');
                $table->foreign('project_id')->references('id')->on('projects')->onDelete('cascade');
            });
        }

        // 5. Project Media Gallery
        if (!Schema::hasTable('project_media')) {
            Schema::create('project_media', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('project_id');
                $table->unsignedBigInteger('media_id');
                $table->string('caption', 255)->nullable();
                $table->integer('sort_order')->default(0);
                $table->timestamps();

                $table->unique(['project_id', 'media_id'], 'uk_project_media');
                $table->foreign('project_id')->references('id')->on('projects')->onDelete('cascade');
                $table->foreign('media_id')->references('id')->on('media')->onDelete('cascade');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('project_media');
        Schema::dropIfExists('project_translations');
        Schema::dropIfExists('projects');
        Schema::dropIfExists('project_category_translations');
        Schema::dropIfExists('project_categories');
    }
};
