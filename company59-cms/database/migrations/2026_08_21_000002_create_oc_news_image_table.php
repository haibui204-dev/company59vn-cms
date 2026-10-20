<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('news_image')) {
            Schema::create('news_image', function (Blueprint $table) {
                $table->id('news_image_id');
                $table->integer('news_id');
                $table->string('image', 255);
                $table->string('caption', 255)->nullable();
                $table->integer('image_sort_order')->default(0);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('news_image');
    }
};
