<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('congtythanhvien', function (Blueprint $table) {
            $table->id('congtythanhvien_id');
            $table->string('logo', 255)->nullable();
            $table->string('image', 255)->nullable();
            $table->string('image_og', 255)->nullable();
            $table->string('region', 50)->default('mien-bac');
            $table->string('phone', 50)->nullable();
            $table->string('email', 100)->nullable();
            $table->string('website', 255)->nullable();
            $table->string('address', 255)->nullable();
            $table->integer('established_year')->nullable();
            $table->integer('sort_order')->default(0);
            $table->tinyInteger('status')->default(1);
            $table->timestamps();
        });

        Schema::create('congtythanhvien_description', function (Blueprint $table) {
            $table->integer('congtythanhvien_id');
            $table->integer('language_id');
            $table->string('name', 255);
            $table->text('short_intro')->nullable();
            $table->longText('description')->nullable();
            $table->text('key_projects')->nullable();
            $table->string('meta_title', 255)->nullable();
            $table->text('meta_description')->nullable();
            $table->primary(['congtythanhvien_id', 'language_id']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('congtythanhvien_description');
        Schema::dropIfExists('congtythanhvien');
    }
};
