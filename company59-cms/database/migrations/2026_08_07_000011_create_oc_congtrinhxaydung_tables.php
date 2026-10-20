<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('congtrinhxaydung', function (Blueprint $table) {
            $table->id('congtrinhxaydung_id');
            $table->integer('category_id')->default(0);
            $table->string('image', 255)->nullable();
            $table->string('image_og', 255)->nullable();
            $table->string('investor', 255)->nullable();
            $table->string('location', 255)->nullable();
            $table->string('scale', 255)->nullable();
            $table->string('execution_time', 100)->nullable();
            $table->string('role', 255)->nullable();
            $table->tinyInteger('noibat')->default(0);
            $table->integer('sort_order')->default(0);
            $table->tinyInteger('status')->default(1);
            $table->json('custom_fields')->nullable();
            $table->integer('viewed')->default(0);
            $table->timestamps();
        });

        Schema::create('congtrinhxaydung_description', function (Blueprint $table) {
            $table->integer('congtrinhxaydung_id');
            $table->integer('language_id');
            $table->string('name', 255);
            $table->text('intro')->nullable();
            $table->longText('description')->nullable();
            $table->string('meta_title', 255)->nullable();
            $table->text('meta_description')->nullable();
            $table->string('meta_keyword', 255)->nullable();
            $table->string('meta_title_og', 255)->nullable();
            $table->text('meta_description_og')->nullable();
            $table->primary(['congtrinhxaydung_id', 'language_id']);
            $table->timestamps();
        });

        Schema::create('congtrinhxaydung_image', function (Blueprint $table) {
            $table->id('congtrinhxaydung_image_id');
            $table->integer('congtrinhxaydung_id');
            $table->string('image', 255);
            $table->string('caption', 255)->nullable();
            $table->integer('image_sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('congtrinhxaydung_image');
        Schema::dropIfExists('congtrinhxaydung_description');
        Schema::dropIfExists('congtrinhxaydung');
    }
};
