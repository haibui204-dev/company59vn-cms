<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('menu', function (Blueprint $table) {
            $table->id('menu_id');
            $table->integer('parent_id')->default(0);
            $table->string('type', 32)->default('link');
            $table->string('link', 255)->nullable();
            $table->string('icon_class', 100)->nullable();
            $table->string('target', 16)->default('_self');
            $table->integer('sort_order')->default(0);
            $table->tinyInteger('status')->default(1);
            $table->timestamps();
        });

        Schema::create('menu_description', function (Blueprint $table) {
            $table->integer('menu_id');
            $table->integer('language_id');
            $table->string('name', 255);
            $table->primary(['menu_id', 'language_id']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('menu_description');
        Schema::dropIfExists('menu');
    }
};
