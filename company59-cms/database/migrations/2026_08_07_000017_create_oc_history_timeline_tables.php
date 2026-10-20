<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('history_timeline', function (Blueprint $table) {
            $table->id('timeline_id');
            $table->integer('year');
            $table->string('image', 255)->nullable();
            $table->integer('sort_order')->default(0);
            $table->tinyInteger('status')->default(1);
            $table->timestamps();
        });

        Schema::create('history_timeline_description', function (Blueprint $table) {
            $table->integer('timeline_id');
            $table->integer('language_id');
            $table->string('title', 255);
            $table->text('summary')->nullable();
            $table->longText('details')->nullable();
            $table->primary(['timeline_id', 'language_id']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('history_timeline_description');
        Schema::dropIfExists('history_timeline');
    }
};
