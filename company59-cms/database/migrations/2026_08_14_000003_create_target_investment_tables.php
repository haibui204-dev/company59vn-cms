<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Investments
        if (!Schema::hasTable('investments')) {
            Schema::create('investments', function (Blueprint $table) {
                $table->id();
                $table->string('slug', 191)->unique();
                $table->unsignedBigInteger('featured_image_id')->nullable();
                $table->string('total_capital', 100)->nullable();
                $table->string('location', 255)->nullable();
                $table->string('land_area', 100)->nullable();
                $table->string('project_status', 100)->default('Đang triển khai');
                $table->boolean('is_active')->default(true);
                $table->integer('sort_order')->default(0);
                $table->timestamps();

                $table->foreign('featured_image_id')->references('id')->on('media')->onDelete('set null');
            });
        }

        // 2. Investment Translations
        if (!Schema::hasTable('investment_translations')) {
            Schema::create('investment_translations', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('investment_id');
                $table->string('locale', 10);
                $table->string('name', 255);
                $table->text('summary')->nullable();
                $table->longText('content')->nullable();
                $table->string('meta_title', 255)->nullable();
                $table->text('meta_description')->nullable();
                $table->timestamps();

                $table->unique(['investment_id', 'locale'], 'uk_investment_locale');
                $table->foreign('investment_id')->references('id')->on('investments')->onDelete('cascade');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('investment_translations');
        Schema::dropIfExists('investments');
    }
};
