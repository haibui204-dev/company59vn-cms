<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('capacity_report', function (Blueprint $table) {
            $table->id('report_id');
            $table->string('file_pdf', 255);
            $table->string('file_size', 50)->nullable();
            $table->string('file_version', 50)->nullable();
            $table->integer('download_count')->default(0);
            $table->integer('sort_order')->default(0);
            $table->tinyInteger('status')->default(1);
            $table->timestamps();
        });

        Schema::create('capacity_report_description', function (Blueprint $table) {
            $table->integer('report_id');
            $table->integer('language_id');
            $table->string('title', 255);
            $table->text('description')->nullable();
            $table->primary(['report_id', 'language_id']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('capacity_report_description');
        Schema::dropIfExists('capacity_report');
    }
};
