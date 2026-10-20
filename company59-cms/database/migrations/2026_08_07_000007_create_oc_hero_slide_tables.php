<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hero_slide', function (Blueprint $table) {
            $table->id('hero_slide_id');
            $table->string('background_image', 255);
            $table->integer('sort_order')->default(0);
            $table->tinyInteger('status')->default(1);
            $table->timestamps();
        });

        Schema::create('hero_slide_description', function (Blueprint $table) {
            $table->integer('hero_slide_id');
            $table->integer('language_id');
            $table->string('badge_text_1', 255)->nullable();
            $table->string('badge_icon_1', 100)->nullable();
            $table->string('badge_text_2', 255)->nullable();
            $table->string('badge_icon_2', 100)->nullable();
            $table->text('title')->nullable();
            $table->string('description', 500)->nullable();
            $table->string('cta_primary_text', 100)->nullable();
            $table->string('cta_primary_link', 255)->nullable();
            $table->string('cta_primary_icon', 100)->nullable();
            $table->string('cta_secondary_text', 100)->nullable();
            $table->string('cta_secondary_link', 255)->nullable();
            $table->primary(['hero_slide_id', 'language_id']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hero_slide_description');
        Schema::dropIfExists('hero_slide');
    }
};
