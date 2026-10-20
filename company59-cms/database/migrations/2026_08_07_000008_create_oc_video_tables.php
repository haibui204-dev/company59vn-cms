<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('video', function (Blueprint $table) {
            $table->id('video_id');
            $table->string('image_poster', 255)->nullable();
            $table->enum('video_type', ['youtube', 'mp4', 'webm'])->default('youtube');
            $table->text('youtube_script')->nullable();
            $table->string('filename_mp4', 255)->nullable();
            $table->string('filename_webm', 255)->nullable();
            $table->tinyInteger('isftp')->default(0);
            $table->tinyInteger('ishome')->default(0);
            $table->string('related_module', 64)->nullable();
            $table->integer('related_id')->nullable();
            $table->integer('sort_order')->default(0);
            $table->tinyInteger('status')->default(1);
            $table->timestamps();
        });

        Schema::create('video_description', function (Blueprint $table) {
            $table->integer('video_id');
            $table->integer('language_id');
            $table->string('name', 255);
            $table->text('description')->nullable();
            $table->primary(['video_id', 'language_id']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('video_description');
        Schema::dropIfExists('video');
    }
};
