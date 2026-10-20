<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leadership', function (Blueprint $table) {
            $table->id('leadership_id');
            $table->string('avatar', 255);
            $table->string('military_rank', 100)->nullable();
            $table->integer('projects_count')->default(0);
            $table->integer('experience_years')->default(0);
            $table->integer('awards_count')->default(0);
            $table->integer('sort_order')->default(0);
            $table->tinyInteger('status')->default(1);
            $table->timestamps();
        });

        Schema::create('leadership_description', function (Blueprint $table) {
            $table->integer('leadership_id');
            $table->integer('language_id');
            $table->string('name', 255);
            $table->string('role', 255)->nullable();
            $table->text('bio')->nullable();
            $table->text('credentials')->nullable();
            $table->primary(['leadership_id', 'language_id']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leadership_description');
        Schema::dropIfExists('leadership');
    }
};
