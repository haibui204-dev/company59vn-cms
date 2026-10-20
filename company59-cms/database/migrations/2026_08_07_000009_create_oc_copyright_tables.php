<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('copyright', function (Blueprint $table) {
            $table->id('copyright_id');
            $table->integer('sort_order')->default(0);
            $table->tinyInteger('status')->default(1);
            $table->timestamps();
        });

        Schema::create('copyright_description', function (Blueprint $table) {
            $table->integer('copyright_id');
            $table->integer('language_id');
            $table->string('name', 255);
            $table->text('description')->nullable();
            $table->primary(['copyright_id', 'language_id']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('copyright_description');
        Schema::dropIfExists('copyright');
    }
};
