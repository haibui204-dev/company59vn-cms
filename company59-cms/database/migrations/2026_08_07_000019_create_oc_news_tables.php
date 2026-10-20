<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('news', function (Blueprint $table) {
            $table->id('news_id');
            $table->integer('category_id')->default(0);
            $table->integer('cate')->default(0);
            $table->string('image', 255)->nullable();
            $table->string('image_og', 255)->nullable();
            $table->tinyInteger('tinhot')->default(0);
            $table->integer('sort_order')->default(0);
            $table->tinyInteger('status')->default(1);
            $table->integer('viewed')->default(0);
            $table->timestamps();
        });

        Schema::create('news_description', function (Blueprint $table) {
            $table->integer('news_id');
            $table->integer('language_id');
            $table->string('name', 255);
            $table->text('intro')->nullable();
            $table->longText('description')->nullable();
            $table->string('meta_title', 255)->nullable();
            $table->text('meta_description')->nullable();
            $table->string('meta_keyword', 255)->nullable();
            $table->string('meta_title_og', 255)->nullable();
            $table->text('meta_description_og')->nullable();
            $table->primary(['news_id', 'language_id']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('news_description');
        Schema::dropIfExists('news');
    }
};
