<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('equipment', function (Blueprint $table) {
            $table->id('equipment_id');
            $table->string('image', 255)->nullable();
            $table->string('category', 100)->nullable();
            $table->integer('quantity')->default(1);
            $table->string('origin', 100)->nullable();
            $table->string('operational_status', 100)->nullable();
            $table->integer('sort_order')->default(0);
            $table->tinyInteger('status')->default(1);
            $table->timestamps();
        });

        Schema::create('equipment_description', function (Blueprint $table) {
            $table->integer('equipment_id');
            $table->integer('language_id');
            $table->string('name', 255);
            $table->text('specs')->nullable();
            $table->text('description')->nullable();
            $table->primary(['equipment_id', 'language_id']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('equipment_description');
        Schema::dropIfExists('equipment');
    }
};
