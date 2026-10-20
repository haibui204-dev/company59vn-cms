<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lang', function (Blueprint $table) {
            $table->id('lang_id');
            $table->string('key', 64);
            $table->string('module', 64)->default('global');
            $table->tinyInteger('frontend')->default(1);
            $table->timestamps();
        });

        Schema::create('lang_description', function (Blueprint $table) {
            $table->integer('lang_id');
            $table->integer('language_id');
            $table->text('name');
            $table->primary(['lang_id', 'language_id']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lang_description');
        Schema::dropIfExists('lang');
    }
};
