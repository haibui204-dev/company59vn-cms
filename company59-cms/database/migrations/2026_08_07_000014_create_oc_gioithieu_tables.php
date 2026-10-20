<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gioithieu', function (Blueprint $table) {
            $table->id('gioithieu_id');
            $table->integer('cate')->default(0);
            $table->string('image_chutich', 255)->nullable();
            $table->string('image_home', 255)->nullable();
            $table->string('image_og', 255)->nullable();
            $table->tinyInteger('ishome')->default(0);
            $table->integer('sort_order')->default(0);
            $table->tinyInteger('status')->default(1);
            $table->timestamps();
        });

        Schema::create('gioithieu_description', function (Blueprint $table) {
            $table->integer('gioithieu_id');
            $table->integer('language_id');
            $table->string('name', 255);
            $table->longText('description')->nullable();
            $table->string('meta_title', 255)->nullable();
            $table->text('meta_description')->nullable();
            $table->string('meta_keyword', 255)->nullable();
            $table->string('meta_title_og', 255)->nullable();
            $table->text('meta_description_og')->nullable();
            $table->primary(['gioithieu_id', 'language_id']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gioithieu_description');
        Schema::dropIfExists('gioithieu');
    }
};
