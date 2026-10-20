<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('duandautu', function (Blueprint $table) {
            $table->id('duandautu_id');
            $table->integer('category_id')->default(0);
            $table->string('image', 255)->nullable();
            $table->string('image_og', 255)->nullable();
            $table->string('total_capital', 255)->nullable();
            $table->string('location', 255)->nullable();
            $table->string('land_area', 255)->nullable();
            $table->string('project_status', 100)->nullable();
            $table->integer('sort_order')->default(0);
            $table->tinyInteger('status')->default(1);
            $table->json('custom_fields')->nullable();
            $table->integer('viewed')->default(0);
            $table->timestamps();
        });

        Schema::create('duandautu_description', function (Blueprint $table) {
            $table->integer('duandautu_id');
            $table->integer('language_id');
            $table->string('name', 255);
            $table->text('intro')->nullable();
            $table->longText('description')->nullable();
            $table->string('meta_title', 255)->nullable();
            $table->text('meta_description')->nullable();
            $table->string('meta_keyword', 255)->nullable();
            $table->string('meta_title_og', 255)->nullable();
            $table->text('meta_description_og')->nullable();
            $table->primary(['duandautu_id', 'language_id']);
            $table->timestamps();
        });

        Schema::create('duandautu_image', function (Blueprint $table) {
            $table->id('duandautu_image_id');
            $table->integer('duandautu_id');
            $table->string('image', 255);
            $table->integer('image_sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('duandautu_image');
        Schema::dropIfExists('duandautu_description');
        Schema::dropIfExists('duandautu');
    }
};
