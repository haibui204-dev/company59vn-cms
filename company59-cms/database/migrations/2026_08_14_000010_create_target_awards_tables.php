<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('awards')) {
            Schema::create('awards', function (Blueprint $table) {
                $table->id();
                $table->string('badge_image', 255)->nullable();
                $table->string('awarding_body', 255)->nullable(); // e.g. "Chủ tịch nước", "Bộ Quốc Phòng"
                $table->integer('year_awarded')->nullable();
                $table->integer('sort_order')->default(0);
                $table->boolean('is_featured')->default(false);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('award_translations')) {
            Schema::create('award_translations', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('award_id');
                $table->string('locale', 10);
                $table->string('title', 255);
                $table->text('description')->nullable();
                $table->timestamps();

                $table->unique(['award_id', 'locale'], 'uk_award_locale');
                $table->foreign('award_id')->references('id')->on('awards')->onDelete('cascade');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('award_translations');
        Schema::dropIfExists('awards');
    }
};
