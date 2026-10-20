<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('language', function (Blueprint $table) {
            $table->id('language_id');
            $table->string('name', 32);
            $table->string('code', 5);
            $table->string('locale', 255)->default('vi-VN');
            $table->string('image', 255)->nullable();
            $table->string('directory', 32)->nullable();
            $table->integer('sort_order')->default(0);
            $table->tinyInteger('status')->default(1);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('language');
    }
};
