<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Redirects Table
        if (!Schema::hasTable('redirects')) {
            Schema::create('redirects', function (Blueprint $table) {
                $table->id();
                $table->string('source_path', 255)->unique();
                $table->string('target_path', 255);
                $table->unsignedSmallInteger('status_code')->default(301);
                $table->unsignedBigInteger('hit_count')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->index(['source_path', 'is_active']);
            });
        }

        // 2. SEO Metadata (Polymorphic)
        if (!Schema::hasTable('seo_metadata')) {
            Schema::create('seo_metadata', function (Blueprint $table) {
                $table->id();
                $table->string('entity_type', 64);
                $table->unsignedBigInteger('entity_id');
                $table->string('locale', 10);
                $table->string('canonical_url', 255)->nullable();
                $table->string('meta_title', 255)->nullable();
                $table->text('meta_description')->nullable();
                $table->string('meta_keywords', 255)->nullable();
                $table->string('og_title', 255)->nullable();
                $table->text('og_description')->nullable();
                $table->unsignedBigInteger('og_image_id')->nullable();
                $table->string('robots', 64)->default('index, follow');
                $table->timestamps();

                $table->unique(['entity_type', 'entity_id', 'locale'], 'uk_seo_entity');
                $table->foreign('og_image_id')->references('id')->on('media')->onDelete('set null');
            });
        }

        // 3. UI Translations Dictionary
        if (!Schema::hasTable('ui_translations')) {
            Schema::create('ui_translations', function (Blueprint $table) {
                $table->id();
                $table->string('group', 64)->default('general');
                $table->string('key', 128);
                $table->string('locale', 10);
                $table->text('value');
                $table->timestamps();

                $table->unique(['group', 'key', 'locale'], 'uk_ui_trans');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ui_translations');
        Schema::dropIfExists('seo_metadata');
        Schema::dropIfExists('redirects');
    }
};
